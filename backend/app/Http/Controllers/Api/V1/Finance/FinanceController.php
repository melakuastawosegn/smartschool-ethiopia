<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Services\Finance\AuditLogService;
use App\Services\Finance\BudgetService;
use App\Services\Finance\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Internal Group 5 API controllers powering the React 18 Finance frontend.
 */
class FinanceController extends Controller
{
    public function __construct(
        private PaymentService $payments,
        private BudgetService $budgets,
        private AuditLogService $audit
    ) {}

    public function dashboard()
    {
        $collected = (float) DB::table('payments')->sum('amount_paid');
        $refunded = (float) DB::table('adjustments')->where('status', 'approved')->where('type', 'refund')->sum('amount');
        $outstanding = (float) DB::table('invoices')->whereNotIn('status', ['paid', 'voided'])->sum('balance_due');
        $overdueCount = DB::table('invoices')->where('status', 'overdue')->count();
        $expenses = (float) DB::table('expenses')->whereIn('status', ['approved', 'disbursed'])->sum('amount');
        $planned = (float) DB::table('budgets')->sum('planned_amount');
        $actual = (float) DB::table('budgets')->sum('actual_amount');

        return response()->json([
            'data' => [
                'net_collected'       => number_format($collected - $refunded, 2, '.', ''),
                'total_outstanding'   => number_format($outstanding, 2, '.', ''),
                'overdue_count'       => $overdueCount,
                'total_expenses'      => number_format($expenses, 2, '.', ''),
                'budget_utilization'  => $planned > 0 ? round(($actual / $planned) * 100, 1) : 0,
                'currency'            => 'ETB',
            ],
        ]);
    }

    public function feeStructures()
    {
        return response()->json(['data' => DB::table('fee_structures')->orderBy('id')->get()]);
    }

    public function storeFeeStructure(Request $request)
    {
        $data = $request->validate([
            'academic_year'    => 'required|string|max:20',
            'grade_level'      => 'required|string|max:60',
            'tuition_fee'      => 'required|numeric|min:0',
            'registration_fee' => 'numeric|min:0',
            'exam_fee'         => 'numeric|min:0',
            'lab_fee'          => 'numeric|min:0',
            'sports_fee'       => 'numeric|min:0',
            'transport_fee'    => 'numeric|min:0',
        ]);

        $total = ($data['tuition_fee'] ?? 0) + ($data['registration_fee'] ?? 0) + ($data['exam_fee'] ?? 0)
            + ($data['lab_fee'] ?? 0) + ($data['sports_fee'] ?? 0) + ($data['transport_fee'] ?? 0);
        $code = 'FS-' . now()->format('Y') . '-' . str_pad((string) (DB::table('fee_structures')->count() + 1), 2, '0', STR_PAD_LEFT);
        $actor = $request->attributes->get('finance_actor');

        $id = DB::table('fee_structures')->insertGetId([
            'code'             => $code,
            'academic_year'    => $data['academic_year'],
            'grade_level'      => $data['grade_level'],
            'tuition_fee'      => number_format($data['tuition_fee'], 2, '.', ''),
            'registration_fee' => number_format($data['registration_fee'] ?? 0, 2, '.', ''),
            'exam_fee'         => number_format($data['exam_fee'] ?? 0, 2, '.', ''),
            'lab_fee'          => number_format($data['lab_fee'] ?? 0, 2, '.', ''),
            'sports_fee'       => number_format($data['sports_fee'] ?? 0, 2, '.', ''),
            'transport_fee'    => number_format($data['transport_fee'] ?? 0, 2, '.', ''),
            'total_base'       => number_format($total, 2, '.', ''),
            'status'           => 'active',
            'created_by'       => $actor?->id,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        $this->audit->record('fee_structure.created', 'fee_structure', $code, null, ['total_base' => $total], $actor, $request->ip());

        return response()->json(['data' => DB::table('fee_structures')->where('id', $id)->first()], 201);
    }

    public function invoices(Request $request)
    {
        $query = DB::table('invoices')
            ->join('students', 'invoices.student_id', '=', 'students.id')
            ->select('invoices.*', 'students.full_name as student_name', 'students.grade_level', 'students.admission_no');

        if ($status = $request->query('status')) {
            $query->where('invoices.status', $status);
        }
        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('students.full_name', 'like', "%{$search}%")
                ->orWhere('invoices.invoice_no', 'like', "%{$search}%"));
        }

        return response()->json(['data' => $query->orderByDesc('invoices.id')->paginate(min((int) $request->query('per_page', 20), 100))]);
    }

    public function showInvoice(int $id)
    {
        $invoice = DB::table('invoices')->where('id', $id)->first();
        if (!$invoice) {
            return response()->json(['message' => 'Invoice not found.'], 404);
        }

        return response()->json([
            'data' => [
                'invoice'  => $invoice,
                'items'    => DB::table('invoice_items')->where('invoice_id', $id)->get(),
                'payments' => DB::table('payments')
                    ->leftJoin('receipts', 'receipts.payment_id', '=', 'payments.id')
                    ->where('payments.invoice_id', $id)
                    ->select('payments.*', 'receipts.receipt_no')
                    ->get(),
            ],
        ]);
    }

    public function batchGenerateInvoices(Request $request)
    {
        $data = $request->validate([
            'fee_structure_id' => 'required|exists:fee_structures,id',
            'term'             => 'required|string|max:40',
            'due_date'         => 'required|date',
        ]);

        $fee = DB::table('fee_structures')->where('id', $data['fee_structure_id'])->first();
        $actor = $request->attributes->get('finance_actor');
        $created = [];

        DB::transaction(function () use ($fee, $data, $actor, &$created, $request) {
            $students = DB::table('students')->where('status', 'active')->get();

            foreach ($students as $student) {
                $scholarship = DB::table('scholarships')
                    ->where('student_id', $student->id)
                    ->where('status', 'approved')
                    ->first();

                $subtotal = (float) $fee->total_base;
                $discount = 0.0;
                if ($scholarship) {
                    $discount = $scholarship->discount_type === 'percent'
                        ? round($subtotal * ((float) $scholarship->value / 100), 2)
                        : min($subtotal, (float) $scholarship->value);
                }
                $total = round(max(0, $subtotal - $discount), 2);
                $seq = DB::table('invoices')->count() + 411;
                $invoiceNo = 'INV-' . now()->format('Y') . '-' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);

                $invoiceId = DB::table('invoices')->insertGetId([
                    'invoice_no'       => $invoiceNo,
                    'student_id'       => $student->id,
                    'fee_structure_id' => $fee->id,
                    'academic_year'    => $fee->academic_year,
                    'term'             => $data['term'],
                    'subtotal'         => number_format($subtotal, 2, '.', ''),
                    'discount_amount'  => number_format($discount, 2, '.', ''),
                    'total_amount'     => number_format($total, 2, '.', ''),
                    'paid_amount'      => '0.00',
                    'balance_due'      => number_format($total, 2, '.', ''),
                    'due_date'         => $data['due_date'],
                    'status'           => 'issued',
                    'created_by'       => $actor?->id,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);

                DB::table('invoice_items')->insert([
                    'invoice_id' => $invoiceId,
                    'description' => "Tuition & Mandatory Fees ({$fee->grade_level})",
                    'item_type' => 'charge',
                    'amount' => number_format($subtotal, 2, '.', ''),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($discount > 0) {
                    DB::table('invoice_items')->insert([
                        'invoice_id' => $invoiceId,
                        'description' => "Approved {$scholarship->type} Discount",
                        'item_type' => 'discount',
                        'amount' => number_format(-$discount, 2, '.', ''),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $created[] = $invoiceNo;
            }

            $this->audit->record('invoices.batch_generated', 'fee_structure', $fee->code, null, ['count' => count($created)], $actor, $request->ip());
        });

        return response()->json(['message' => count($created) . ' invoices generated.', 'data' => $created], 201);
    }

    public function payments()
    {
        $rows = DB::table('payments')
            ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
            ->join('students', 'payments.student_id', '=', 'students.id')
            ->leftJoin('receipts', 'receipts.payment_id', '=', 'payments.id')
            ->select('payments.*', 'invoices.invoice_no', 'students.full_name as student_name', 'students.grade_level', 'receipts.receipt_no')
            ->orderByDesc('payments.id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storePayment(Request $request)
    {
        $data = $request->validate([
            'invoice_id'     => 'required|integer|exists:invoices,id',
            'amount_paid'    => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:Cash,Bank Transfer,POS,Telebirr,CBE Birr,Chapa',
            'reference_no'   => 'required|string|max:100',
            'payment_date'   => 'nullable|date',
        ]);

        $actor = $request->attributes->get('finance_actor');
        $result = $this->payments->collect($data, $actor, $request->ip());

        return response()->json(['message' => 'Payment recorded and receipt issued.', 'data' => $result], 201);
    }

    public function scholarships()
    {
        $rows = DB::table('scholarships')
            ->join('students', 'scholarships.student_id', '=', 'students.id')
            ->select('scholarships.*', 'students.full_name as student_name', 'students.grade_level')
            ->orderByDesc('scholarships.id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function budgets()
    {
        $rows = DB::table('budgets')
            ->join('departments', 'budgets.department_id', '=', 'departments.id')
            ->select('budgets.*', 'departments.name as department_name', 'departments.code as department_code')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function expenses()
    {
        $rows = DB::table('expenses')
            ->join('departments', 'expenses.department_id', '=', 'departments.id')
            ->leftJoin('vendors', 'expenses.vendor_id', '=', 'vendors.id')
            ->select('expenses.*', 'departments.name as department_name', 'vendors.name as vendor_name')
            ->orderByDesc('expenses.id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'category'      => 'required|string|max:60',
            'description'   => 'required|string',
            'amount'        => 'required|numeric|min:0.01',
            'expense_date'  => 'nullable|date',
        ]);

        $check = $this->budgets->evaluate((int) $data['department_id'], (float) $data['amount']);
        $actor = $request->attributes->get('finance_actor');

        $id = DB::table('expenses')->insertGetId([
            'department_id' => $data['department_id'],
            'category'      => $data['category'],
            'description'   => $data['description'],
            'amount'        => number_format((float) $data['amount'], 2, '.', ''),
            'expense_date'  => $data['expense_date'] ?? now()->toDateString(),
            'source'        => 'manual',
            'status'        => 'pending',
            'requested_by'  => $actor?->id,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        $this->audit->record('expense.submitted', 'expense', $id, null, ['amount' => $data['amount'], 'budget_check' => $check], $actor, $request->ip());

        return response()->json([
            'data'         => DB::table('expenses')->where('id', $id)->first(),
            'budget_check' => $check,
        ], 201);
    }

    public function approveExpense(Request $request, int $id)
    {
        $expense = DB::table('expenses')->where('id', $id)->first();
        if (!$expense) {
            return response()->json(['message' => 'Expense not found.'], 404);
        }

        $actor = $request->attributes->get('finance_actor');
        if ($actor?->id && $expense->requested_by && $actor->id === $expense->requested_by) {
            return response()->json(['message' => 'Separation of duties: cannot approve your own expense.'], 403);
        }

        $check = $this->budgets->evaluate((int) $expense->department_id, (float) $expense->amount);
        if (!$check['allowed']) {
            return response()->json(['message' => $check['message'], 'budget_check' => $check], 422);
        }

        $voucher = 'PV-' . now()->format('Y') . '-' . str_pad((string) (313 + DB::table('expenses')->whereNotNull('voucher_no')->count()), 4, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($expense, $voucher, $actor, $request) {
            DB::table('expenses')->where('id', $expense->id)->update([
                'voucher_no'  => $voucher,
                'status'      => 'disbursed',
                'approved_by' => $actor?->id,
                'approved_at' => now(),
                'updated_at'  => now(),
            ]);

            DB::table('budgets')->where('department_id', $expense->department_id)->increment('actual_amount', (float) $expense->amount);

            $this->audit->record('expense.approved', 'expense', $voucher, ['status' => $expense->status], ['status' => 'disbursed', 'amount' => $expense->amount], $actor, $request->ip());
        });

        return response()->json(['message' => 'Expense approved & disbursed.', 'voucher_no' => $voucher, 'budget_check' => $check]);
    }

    public function adjustments()
    {
        $rows = DB::table('adjustments')
            ->join('invoices', 'adjustments.invoice_id', '=', 'invoices.id')
            ->select('adjustments.*', 'invoices.invoice_no')
            ->orderByDesc('adjustments.id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeAdjustment(Request $request)
    {
        $data = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'type'       => 'required|in:refund,credit_memo,debit_memo',
            'amount'     => 'required|numeric|min:0.01',
            'method'     => 'nullable|string|max:40',
            'reason'     => 'required|string',
        ]);

        $prefix = $data['type'] === 'debit_memo' ? 'DMN' : ($data['type'] === 'credit_memo' ? 'CMN' : 'CRN');
        $memoNo = $prefix . '-' . now()->format('Y') . '-' . str_pad((string) (DB::table('adjustments')->count() + 20), 3, '0', STR_PAD_LEFT);
        $actor = $request->attributes->get('finance_actor');

        $id = DB::table('adjustments')->insertGetId([
            'memo_no'      => $memoNo,
            'invoice_id'   => $data['invoice_id'],
            'type'         => $data['type'],
            'amount'       => number_format((float) $data['amount'], 2, '.', ''),
            'method'       => $data['method'] ?? 'Account Credit',
            'reason'       => $data['reason'],
            'status'       => 'pending',
            'requested_by' => $actor?->id,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        $this->audit->record('adjustment.requested', 'adjustment', $memoNo, null, $data, $actor, $request->ip());

        return response()->json(['data' => DB::table('adjustments')->where('id', $id)->first()], 201);
    }

    public function debts()
    {
        $rows = DB::table('invoices')
            ->join('students', 'invoices.student_id', '=', 'students.id')
            ->where('invoices.balance_due', '>', 0)
            ->where('invoices.status', '!=', 'voided')
            ->select('invoices.*', 'students.full_name as student_name', 'students.grade_level', 'students.guardian_name', 'students.guardian_phone')
            ->orderBy('invoices.due_date')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function auditLogs()
    {
        return response()->json(['data' => DB::table('financial_audit_logs')->orderByDesc('id')->limit(200)->get()]);
    }
}
