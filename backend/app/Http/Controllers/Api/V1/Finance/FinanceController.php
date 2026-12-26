<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Events\Finance\InvoiceIssued;
use App\Http\Controllers\Controller;
use App\Services\Finance\AuditLogService;
use App\Services\Finance\BudgetService;
use App\Services\Finance\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Group 5 Internal API controller (/api/v1/finance/*).
 * Owns ONLY fin_* tables; reads stu_students and plt_departments read-only.
 */
class FinanceController extends Controller
{
    public function __construct(
        private PaymentService $payments,
        private BudgetService $budgets,
        private AuditLogService $audit
    ) {}

    public function dashboard(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $collected = (float) DB::table('fin_payments')->where('school_id', $schoolId)->sum('amount_paid');
        $refunded = (float) DB::table('fin_adjustments')->where('school_id', $schoolId)->where('status', 'approved')->where('type', 'refund')->sum('amount');
        $outstanding = (float) DB::table('fin_invoices')->where('school_id', $schoolId)->whereNotIn('status', ['paid', 'voided'])->sum('balance_due');
        $overdueCount = DB::table('fin_invoices')->where('school_id', $schoolId)->where('status', 'overdue')->count();
        $expenses = (float) DB::table('fin_expenses')->where('school_id', $schoolId)->whereIn('status', ['approved', 'disbursed'])->sum('amount');
        $planned = (float) DB::table('fin_budgets')->where('school_id', $schoolId)->sum('planned_amount');
        $actual = (float) DB::table('fin_budgets')->where('school_id', $schoolId)->sum('actual_amount');

        return response()->json([
            'data' => [
                'net_collected'      => number_format($collected - $refunded, 2, '.', ''),
                'total_outstanding'  => number_format($outstanding, 2, '.', ''),
                'overdue_count'      => $overdueCount,
                'total_expenses'     => number_format($expenses, 2, '.', ''),
                'budget_utilization' => $planned > 0 ? round(($actual / $planned) * 100, 1) : 0,
                'currency'           => 'ETB',
            ],
        ]);
    }

    public function studentsLookup(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        // Safe read-only projection — NEVER reads stu_health_records or stu_discipline_incidents
        $rows = DB::table('stu_students')
            ->where('school_id', $schoolId)
            ->whereNull('deleted_at')
            ->select('id', 'admission_no', 'full_name', 'grade_level', 'section', 'status', 'enrollment_date')
            ->orderBy('full_name')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function departmentsLookup(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $rows = DB::table('plt_departments')
            ->where('school_id', $schoolId)
            ->select('id', 'code', 'name')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function feeStructures(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        return response()->json(['data' => DB::table('fin_fee_structures')->where('school_id', $schoolId)->orderBy('id')->get()]);
    }

    public function storeFeeStructure(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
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

        $total = round(
            (float) ($data['tuition_fee'] ?? 0) + (float) ($data['registration_fee'] ?? 0)
            + (float) ($data['exam_fee'] ?? 0) + (float) ($data['lab_fee'] ?? 0)
            + (float) ($data['sports_fee'] ?? 0) + (float) ($data['transport_fee'] ?? 0),
            2
        );
        $code = 'FS-' . now()->format('Y') . '-' . str_pad((string) (DB::table('fin_fee_structures')->where('school_id', $schoolId)->count() + 1), 2, '0', STR_PAD_LEFT);
        $actor = $request->attributes->get('auth_actor');

        $id = DB::table('fin_fee_structures')->insertGetId([
            'school_id'        => $schoolId,
            'code'             => $code,
            'academic_year'    => $data['academic_year'],
            'grade_level'      => $data['grade_level'],
            'tuition_fee'      => number_format((float) $data['tuition_fee'], 2, '.', ''),
            'registration_fee' => number_format((float) ($data['registration_fee'] ?? 0), 2, '.', ''),
            'exam_fee'         => number_format((float) ($data['exam_fee'] ?? 0), 2, '.', ''),
            'lab_fee'          => number_format((float) ($data['lab_fee'] ?? 0), 2, '.', ''),
            'sports_fee'       => number_format((float) ($data['sports_fee'] ?? 0), 2, '.', ''),
            'transport_fee'    => number_format((float) ($data['transport_fee'] ?? 0), 2, '.', ''),
            'total_base'       => number_format($total, 2, '.', ''),
            'status'           => 'active',
            'created_by'       => $actor?->id,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        $this->audit->record('fee_structure.created', 'fee_structure', $code, null, ['total_base' => number_format($total, 2, '.', '')], $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));

        return response()->json(['data' => DB::table('fin_fee_structures')->where('id', $id)->first()], 201);
    }

    public function invoices(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $query = DB::table('fin_invoices')
            ->join('stu_students', 'fin_invoices.student_id', '=', 'stu_students.id')
            ->where('fin_invoices.school_id', $schoolId)
            ->select('fin_invoices.*', 'stu_students.full_name as student_name', 'stu_students.grade_level', 'stu_students.admission_no');

        if ($status = $request->query('status')) {
            $query->where('fin_invoices.status', $status);
        }
        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('stu_students.full_name', 'like', "%{$search}%")
                ->orWhere('fin_invoices.invoice_no', 'like', "%{$search}%"));
        }

        return response()->json(['data' => $query->orderByDesc('fin_invoices.id')->paginate(min((int) $request->query('limit', $request->query('per_page', 20)), 100))]);
    }

    public function showInvoice(Request $request, int $id)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $invoice = DB::table('fin_invoices')->where('school_id', $schoolId)->where('id', $id)->first();
        if (!$invoice) {
            return response()->json(['message' => 'Invoice not found.'], 404);
        }

        return response()->json([
            'data' => [
                'invoice'  => $invoice,
                'items'    => DB::table('fin_invoice_items')->where('invoice_id', $id)->get(),
                'payments' => DB::table('fin_payments')
                    ->leftJoin('fin_receipts', 'fin_receipts.payment_id', '=', 'fin_payments.id')
                    ->where('fin_payments.invoice_id', $id)
                    ->select('fin_payments.*', 'fin_receipts.receipt_no')
                    ->get(),
            ],
        ]);
    }

    public function batchGenerateInvoices(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $data = $request->validate([
            'fee_structure_id' => 'required|exists:fin_fee_structures,id',
            'term'             => 'required|string|max:40',
            'due_date'         => 'required|date',
        ]);

        $fee = DB::table('fin_fee_structures')->where('school_id', $schoolId)->where('id', $data['fee_structure_id'])->first();
        if (!$fee) {
            return response()->json(['message' => 'Fee structure not found.'], 404);
        }

        $actor = $request->attributes->get('auth_actor');
        $created = [];

        DB::transaction(function () use ($schoolId, $fee, $data, $actor, &$created, $request) {
            $students = DB::table('stu_students')
                ->where('school_id', $schoolId)
                ->where('status', 'active')
                ->whereNull('deleted_at')
                ->get();

            foreach ($students as $student) {
                $scholarship = DB::table('fin_scholarships')
                    ->where('school_id', $schoolId)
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
                $seq = DB::table('fin_invoices')->where('school_id', $schoolId)->count() + 411;
                $invoiceNo = 'INV-' . now()->format('Y') . '-' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);

                $invoiceId = DB::table('fin_invoices')->insertGetId([
                    'school_id'        => $schoolId,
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

                DB::table('fin_invoice_items')->insert([
                    'invoice_id'  => $invoiceId,
                    'description' => "Tuition & Mandatory Fees ({$fee->grade_level})",
                    'item_type'   => 'charge',
                    'amount'      => number_format($subtotal, 2, '.', ''),
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);

                if ($discount > 0) {
                    DB::table('fin_invoice_items')->insert([
                        'invoice_id'  => $invoiceId,
                        'description' => "Approved {$scholarship->type} Discount",
                        'item_type'   => 'discount',
                        'amount'      => number_format(-$discount, 2, '.', ''),
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                }

                $created[] = $invoiceNo;
                $totalStr = number_format($total, 2, '.', '');
                $studentIdInt = (int) $student->id;

                DB::afterCommit(function () use ($schoolId, $invoiceNo, $studentIdInt, $totalStr) {
                    event(new InvoiceIssued(
                        schoolId: $schoolId,
                        invoiceNo: $invoiceNo,
                        studentId: $studentIdInt,
                        totalAmount: $totalStr
                    ));
                });
            }

            $this->audit->record('invoices.batch_generated', 'fee_structure', $fee->code, null, ['count' => count($created)], $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));
        });

        return response()->json(['message' => count($created) . ' invoices generated.', 'data' => $created], 201);
    }

    public function payments(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $rows = DB::table('fin_payments')
            ->join('fin_invoices', 'fin_payments.invoice_id', '=', 'fin_invoices.id')
            ->join('stu_students', 'fin_payments.student_id', '=', 'stu_students.id')
            ->leftJoin('fin_receipts', 'fin_receipts.payment_id', '=', 'fin_payments.id')
            ->where('fin_payments.school_id', $schoolId)
            ->select('fin_payments.*', 'fin_invoices.invoice_no', 'stu_students.full_name as student_name', 'stu_students.grade_level', 'fin_receipts.receipt_no')
            ->orderByDesc('fin_payments.id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storePayment(Request $request)
    {
        $data = $request->validate([
            'invoice_id'     => 'required|integer|exists:fin_invoices,id',
            'amount_paid'    => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:Cash,Bank Transfer,POS,Telebirr,CBE Birr,Chapa',
            'reference_no'   => 'required|string|max:100',
            'payment_date'   => 'nullable|date',
        ]);

        $actor = $request->attributes->get('auth_actor');
        $result = $this->payments->collect($data, $actor, $request->ip(), $request->attributes->get('request_id'));

        return response()->json(['message' => 'Payment recorded and receipt issued.', 'data' => $result], 201);
    }

    public function scholarships(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $rows = DB::table('fin_scholarships')
            ->join('stu_students', 'fin_scholarships.student_id', '=', 'stu_students.id')
            ->where('fin_scholarships.school_id', $schoolId)
            ->select('fin_scholarships.*', 'stu_students.full_name as student_name', 'stu_students.grade_level')
            ->orderByDesc('fin_scholarships.id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function budgets(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $rows = DB::table('fin_budgets')
            ->join('plt_departments', 'fin_budgets.department_id', '=', 'plt_departments.id')
            ->where('fin_budgets.school_id', $schoolId)
            ->select('fin_budgets.*', 'plt_departments.name as department_name', 'plt_departments.code as department_code')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function expenses(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $rows = DB::table('fin_expenses')
            ->join('plt_departments', 'fin_expenses.department_id', '=', 'plt_departments.id')
            ->leftJoin('fin_vendors', 'fin_expenses.vendor_id', '=', 'fin_vendors.id')
            ->where('fin_expenses.school_id', $schoolId)
            ->select('fin_expenses.*', 'plt_departments.name as department_name', 'fin_vendors.name as vendor_name')
            ->orderByDesc('fin_expenses.id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeExpense(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $data = $request->validate([
            'department_id' => 'required|exists:plt_departments,id',
            'category'      => 'required|string|max:60',
            'description'   => 'required|string',
            'amount'        => 'required|numeric|min:0.01',
            'expense_date'  => 'nullable|date',
        ]);

        $check = $this->budgets->evaluate((int) $data['department_id'], $data['amount'], '2026/2027', $schoolId);
        $actor = $request->attributes->get('auth_actor');

        $id = DB::table('fin_expenses')->insertGetId([
            'school_id'     => $schoolId,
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

        $this->audit->record('expense.submitted', 'expense', $id, null, ['amount' => number_format((float) $data['amount'], 2, '.', ''), 'budget_check' => $check], $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));

        return response()->json([
            'data'         => DB::table('fin_expenses')->where('id', $id)->first(),
            'budget_check' => $check,
        ], 201);
    }

    public function approveExpense(Request $request, int $id)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $expense = DB::table('fin_expenses')->where('school_id', $schoolId)->where('id', $id)->first();
        if (!$expense) {
            return response()->json(['message' => 'Expense not found.'], 404);
        }

        $actor = $request->attributes->get('auth_actor');
        if ($actor?->id && $expense->requested_by && (int) $actor->id === (int) $expense->requested_by) {
            return response()->json(['message' => 'Separation of duties: cannot approve your own expense.'], 403);
        }

        $check = $this->budgets->evaluate((int) $expense->department_id, $expense->amount, '2026/2027', $schoolId);
        if (!$check['allowed']) {
            return response()->json(['message' => $check['message'], 'budget_check' => $check], 422);
        }

        $voucher = 'PV-' . now()->format('Y') . '-' . str_pad((string) (313 + DB::table('fin_expenses')->whereNotNull('voucher_no')->count()), 4, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($expense, $voucher, $actor, $request, $schoolId) {
            DB::table('fin_expenses')->where('id', $expense->id)->update([
                'voucher_no'  => $voucher,
                'status'      => 'disbursed',
                'approved_by' => $actor?->id,
                'approved_at' => now(),
                'updated_at'  => now(),
            ]);

            DB::table('fin_budgets')
                ->where('school_id', $schoolId)
                ->where('department_id', $expense->department_id)
                ->increment('actual_amount', (float) $expense->amount);

            $this->audit->record('expense.approved', 'expense', $voucher, ['status' => $expense->status], ['status' => 'disbursed', 'amount' => $expense->amount], $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));
        });

        return response()->json(['message' => 'Expense approved & disbursed.', 'voucher_no' => $voucher, 'budget_check' => $check]);
    }

    public function adjustments(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $rows = DB::table('fin_adjustments')
            ->join('fin_invoices', 'fin_adjustments.invoice_id', '=', 'fin_invoices.id')
            ->where('fin_adjustments.school_id', $schoolId)
            ->select('fin_adjustments.*', 'fin_invoices.invoice_no')
            ->orderByDesc('fin_adjustments.id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function storeAdjustment(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $data = $request->validate([
            'invoice_id' => 'required|exists:fin_invoices,id',
            'type'       => 'required|in:refund,credit_memo,debit_memo',
            'amount'     => 'required|numeric|min:0.01',
            'method'     => 'nullable|string|max:40',
            'reason'     => 'required|string',
        ]);

        $prefix = $data['type'] === 'debit_memo' ? 'DMN' : ($data['type'] === 'credit_memo' ? 'CMN' : 'CRN');
        $memoNo = $prefix . '-' . now()->format('Y') . '-' . str_pad((string) (DB::table('fin_adjustments')->where('school_id', $schoolId)->count() + 20), 3, '0', STR_PAD_LEFT);
        $actor = $request->attributes->get('auth_actor');

        $id = DB::table('fin_adjustments')->insertGetId([
            'school_id'    => $schoolId,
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

        $this->audit->record('adjustment.requested', 'adjustment', $memoNo, null, $data, $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));

        return response()->json(['data' => DB::table('fin_adjustments')->where('id', $id)->first()], 201);
    }

    public function debts(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $rows = DB::table('fin_invoices')
            ->join('stu_students', 'fin_invoices.student_id', '=', 'stu_students.id')
            ->leftJoin('stu_guardian_student', function ($join) {
                $join->on('stu_guardian_student.student_id', '=', 'stu_students.id')
                     ->where('stu_guardian_student.is_primary_billing', '=', true);
            })
            ->leftJoin('stu_guardians', 'stu_guardians.id', '=', 'stu_guardian_student.guardian_id')
            ->where('fin_invoices.school_id', $schoolId)
            ->where('fin_invoices.balance_due', '>', 0)
            ->where('fin_invoices.status', '!=', 'voided')
            ->select('fin_invoices.*', 'stu_students.full_name as student_name', 'stu_students.grade_level', 'stu_guardians.full_name as guardian_name', 'stu_guardians.phone as guardian_phone')
            ->orderBy('fin_invoices.due_date')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function auditLogs(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        return response()->json(['data' => DB::table('fin_audit_logs')->where('school_id', $schoolId)->orderByDesc('id')->limit(200)->get()]);
    }

    public function receipt(Request $request, string $receiptNo)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $receipt = DB::table('fin_receipts')
            ->join('fin_payments', 'fin_receipts.payment_id', '=', 'fin_payments.id')
            ->join('fin_invoices', 'fin_payments.invoice_id', '=', 'fin_invoices.id')
            ->join('stu_students', 'fin_payments.student_id', '=', 'stu_students.id')
            ->where('fin_payments.school_id', $schoolId)
            ->where('fin_receipts.receipt_no', $receiptNo)
            ->select(
                'fin_receipts.receipt_no',
                'fin_receipts.verification_hash',
                'fin_receipts.issued_at',
                'fin_payments.amount_paid',
                'fin_payments.payment_method',
                'fin_payments.reference_no',
                'fin_payments.payment_date',
                'fin_invoices.invoice_no',
                'stu_students.full_name as student_name'
            )
            ->first();

        if (!$receipt) {
            return response()->json(['message' => 'Receipt not found.'], 404);
        }

        $receipt->amount_paid = $this->payments->decimalString($receipt->amount_paid);
        return response()->json(['data' => $receipt]);
    }

    public function toggleFeeStructureStatus(Request $request, int $id)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $fee = DB::table('fin_fee_structures')->where('school_id', $schoolId)->where('id', $id)->first();
        if (!$fee) {
            return response()->json(['message' => 'Fee structure not found.'], 404);
        }

        $newStatus = $fee->status === 'active' ? 'archived' : 'active';
        DB::table('fin_fee_structures')->where('id', $id)->update(['status' => $newStatus, 'updated_at' => now()]);

        $actor = $request->attributes->get('auth_actor');
        $this->audit->record('fee_structure.status_changed', 'fee_structure', $fee->code, ['status' => $fee->status], ['status' => $newStatus], $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));

        return response()->json(['data' => DB::table('fin_fee_structures')->where('id', $id)->first()]);
    }

    public function voidInvoice(Request $request, int $id)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $data = $request->validate(['reason' => 'nullable|string|max:255']);
        $invoice = DB::table('fin_invoices')->where('school_id', $schoolId)->where('id', $id)->first();
        if (!$invoice) {
            return response()->json(['message' => 'Invoice not found.'], 404);
        }
        if ((float) $invoice->paid_amount > 0) {
            return response()->json(['message' => 'Cannot void an invoice with recorded payments. Issue a refund/credit memo instead.'], 422);
        }

        DB::table('fin_invoices')->where('id', $id)->update([
            'status'      => 'voided',
            'balance_due' => '0.00',
            'void_reason' => $data['reason'] ?? 'Voided by authorized staff (history preserved).',
            'updated_at'  => now(),
        ]);

        $actor = $request->attributes->get('auth_actor');
        $this->audit->record('invoice.voided', 'invoice', $invoice->invoice_no, ['status' => $invoice->status, 'balance_due' => $invoice->balance_due], ['status' => 'voided', 'balance_due' => '0.00'], $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));

        return response()->json(['message' => 'Invoice voided (history preserved).', 'data' => DB::table('fin_invoices')->where('id', $id)->first()]);
    }

    public function storeScholarship(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $data = $request->validate([
            'student_id'    => 'required|integer|exists:stu_students,id',
            'type'          => 'required|string|max:40',
            'discount_type' => 'required|in:percent,fixed',
            'value'         => 'required|numeric|min:0.01',
            'reason'        => 'required|string',
            'academic_year' => 'nullable|string|max:20',
        ]);

        $code = 'SCH-' . str_pad((string) (DB::table('fin_scholarships')->where('school_id', $schoolId)->count() + 1), 3, '0', STR_PAD_LEFT);
        $actor = $request->attributes->get('auth_actor');

        $id = DB::table('fin_scholarships')->insertGetId([
            'school_id'     => $schoolId,
            'code'          => $code,
            'student_id'    => $data['student_id'],
            'academic_year' => $data['academic_year'] ?? '2026/2027',
            'type'          => $data['type'],
            'discount_type' => $data['discount_type'],
            'value'         => $this->payments->decimalString($data['value']),
            'reason'        => $data['reason'],
            'status'        => 'pending',
            'requested_by'  => $actor?->id,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        $this->audit->record('scholarship.requested', 'scholarship', $code, null, $data, $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));

        return response()->json(['data' => DB::table('fin_scholarships')->where('id', $id)->first()], 201);
    }

    public function decideScholarship(Request $request, int $id)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $data = $request->validate(['status' => 'required|in:approved,rejected']);
        $scholarship = DB::table('fin_scholarships')->where('school_id', $schoolId)->where('id', $id)->first();
        if (!$scholarship) {
            return response()->json(['message' => 'Scholarship not found.'], 404);
        }

        $actor = $request->attributes->get('auth_actor');
        DB::table('fin_scholarships')->where('id', $id)->update([
            'status'      => $data['status'],
            'approved_by' => $actor?->id,
            'approved_at' => now(),
            'updated_at'  => now(),
        ]);

        $this->audit->record("scholarship.{$data['status']}", 'scholarship', $scholarship->code, ['status' => $scholarship->status], ['status' => $data['status']], $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));

        return response()->json(['data' => DB::table('fin_scholarships')->where('id', $id)->first()]);
    }

    public function rejectExpense(Request $request, int $id)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $expense = DB::table('fin_expenses')->where('school_id', $schoolId)->where('id', $id)->first();
        if (!$expense) {
            return response()->json(['message' => 'Expense not found.'], 404);
        }

        DB::table('fin_expenses')->where('id', $id)->update(['status' => 'rejected', 'updated_at' => now()]);
        $actor = $request->attributes->get('auth_actor');
        $this->audit->record('expense.rejected', 'expense', $id, ['status' => $expense->status], ['status' => 'rejected'], $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));

        return response()->json(['message' => 'Expense rejected.', 'data' => DB::table('fin_expenses')->where('id', $id)->first()]);
    }

    public function updateBudget(Request $request, ?int $id = null)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $data = $request->validate([
            'budget_id'      => 'nullable|integer|exists:fin_budgets,id',
            'planned_amount' => 'required|numeric|min:0',
        ]);

        $targetId = $id ?? ($data['budget_id'] ?? null);
        $budget = $targetId
            ? DB::table('fin_budgets')->where('school_id', $schoolId)->where('id', $targetId)->first()
            : null;
        if (!$budget) {
            return response()->json(['message' => 'Budget record not found.'], 404);
        }

        $planned = $this->payments->decimalString($data['planned_amount']);
        DB::table('fin_budgets')->where('id', $budget->id)->update(['planned_amount' => $planned, 'updated_at' => now()]);

        $actor = $request->attributes->get('auth_actor');
        $this->audit->record('budget.revised', 'budget', $budget->id, ['planned_amount' => $this->payments->decimalString($budget->planned_amount)], ['planned_amount' => $planned], $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));

        $updated = DB::table('fin_budgets')->where('id', $budget->id)->first();
        $updated->planned_amount = $this->payments->decimalString($updated->planned_amount);
        return response()->json(['data' => $updated]);
    }

    public function paymentPlans(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $rows = DB::table('fin_payment_plans')
            ->join('fin_invoices', 'fin_payment_plans.invoice_id', '=', 'fin_invoices.id')
            ->join('stu_students', 'fin_invoices.student_id', '=', 'stu_students.id')
            ->where('fin_payment_plans.school_id', $schoolId)
            ->select('fin_payment_plans.*', 'fin_invoices.invoice_no', 'stu_students.full_name as student_name')
            ->orderByDesc('fin_payment_plans.id')
            ->get()
            ->map(function ($row) {
                $row->installments = json_decode($row->installments, true) ?? [];
                $row->total_due = $this->payments->decimalString($row->total_due);
                return $row;
            });

        return response()->json(['data' => $rows]);
    }

    public function storePaymentPlan(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $data = $request->validate([
            'invoice_id' => 'required|integer|exists:fin_invoices,id',
            'months'     => 'required|integer|min:2|max:12',
        ]);

        $invoice = DB::table('fin_invoices')->where('school_id', $schoolId)->where('id', $data['invoice_id'])->first();
        if (!$invoice || (float) $invoice->balance_due <= 0) {
            return response()->json(['message' => 'Invoice has no remaining balance to schedule.'], 422);
        }

        $totalScaled = (int) round((float) $invoice->balance_due * 100);
        $months = (int) $data['months'];
        $chunkScaled = intdiv($totalScaled, $months);
        $installments = [];
        for ($i = 0; $i < $months; $i++) {
            $amtScaled = ($i === $months - 1) ? ($totalScaled - $chunkScaled * ($months - 1)) : $chunkScaled;
            $installments[] = [
                'label'    => 'Installment ' . ($i + 1),
                'due_date' => now()->addMonths($i + 1)->toDateString(),
                'amount'   => number_format($amtScaled / 100, 2, '.', ''),
                'paid'     => false,
            ];
        }

        $code = 'PP-' . str_pad((string) (DB::table('fin_payment_plans')->where('school_id', $schoolId)->count() + 1), 3, '0', STR_PAD_LEFT);
        $actor = $request->attributes->get('auth_actor');

        $id = DB::table('fin_payment_plans')->insertGetId([
            'school_id'    => $schoolId,
            'code'         => $code,
            'invoice_id'   => $invoice->id,
            'total_due'    => $this->payments->decimalString($invoice->balance_due),
            'installments' => json_encode($installments),
            'status'       => 'active',
            'created_by'   => $actor?->id,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        $this->audit->record('payment_plan.created', 'payment_plan', $code, null, ['invoice_no' => $invoice->invoice_no, 'months' => $months], $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));

        $plan = DB::table('fin_payment_plans')->where('id', $id)->first();
        $plan->installments = $installments;
        return response()->json(['data' => $plan], 201);
    }

    public function decideAdjustment(Request $request, int $id)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $data = $request->validate(['status' => 'required|in:approved,rejected']);
        $adj = DB::table('fin_adjustments')->where('school_id', $schoolId)->where('id', $id)->first();
        if (!$adj) {
            return response()->json(['message' => 'Adjustment not found.'], 404);
        }
        if ($adj->status !== 'pending') {
            return response()->json(['message' => 'Adjustment has already been decided.'], 422);
        }

        $actor = $request->attributes->get('auth_actor');

        DB::transaction(function () use ($adj, $data, $actor, $request, $schoolId) {
            DB::table('fin_adjustments')->where('id', $adj->id)->update([
                'status'      => $data['status'],
                'approved_by' => $actor?->id,
                'approved_at' => now(),
                'updated_at'  => now(),
            ]);

            if ($data['status'] === 'approved') {
                $inv = DB::table('fin_invoices')->where('id', $adj->invoice_id)->lockForUpdate()->first();
                if ($inv && $inv->status !== 'voided') {
                    $adjScaled = (int) round((float) $adj->amount * 100);
                    $balScaled = (int) round((float) $inv->balance_due * 100);
                    $totScaled = (int) round((float) $inv->total_amount * 100);

                    if ($adj->type === 'debit_memo') {
                        $totScaled += $adjScaled;
                        $balScaled += $adjScaled;
                    } else {
                        $balScaled = max(0, $balScaled - $adjScaled);
                    }

                    DB::table('fin_invoices')->where('id', $inv->id)->update([
                        'total_amount' => number_format($totScaled / 100, 2, '.', ''),
                        'balance_due'  => number_format($balScaled / 100, 2, '.', ''),
                        'updated_at'   => now(),
                    ]);
                }
            }

            $this->audit->record("adjustment.{$data['status']}", 'adjustment', $adj->memo_no, ['status' => $adj->status], ['status' => $data['status'], 'amount' => $this->payments->decimalString($adj->amount)], $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));
        });

        return response()->json(['data' => DB::table('fin_adjustments')->where('id', $id)->first()]);
    }

    public function reconciliations(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $rows = DB::table('fin_daily_reconciliations')
            ->leftJoin('users', 'fin_daily_reconciliations.cashier_id', '=', 'users.id')
            ->where('fin_daily_reconciliations.school_id', $schoolId)
            ->select('fin_daily_reconciliations.*', 'users.name as cashier_name')
            ->orderByDesc('fin_daily_reconciliations.id')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function closeDay(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $data = $request->validate([
            'reconcile_date'     => 'required|date',
            'counted_cash_total' => 'required|numeric|min:0',
            'notes'              => 'nullable|string',
        ]);

        $date = $data['reconcile_date'];
        $cashScaled = (int) round((float) DB::table('fin_payments')
            ->where('school_id', $schoolId)
            ->where('payment_date', $date)
            ->where('payment_method', 'Cash')
            ->sum('amount_paid') * 100);
        $digitalScaled = (int) round((float) DB::table('fin_payments')
            ->where('school_id', $schoolId)
            ->where('payment_date', $date)
            ->where('payment_method', '!=', 'Cash')
            ->sum('amount_paid') * 100);
        $countedScaled = (int) round((float) $data['counted_cash_total'] * 100);
        $diffScaled = $countedScaled - $cashScaled;
        $status = $diffScaled === 0 ? 'reconciled' : 'flagged';

        $actor = $request->attributes->get('auth_actor');
        $id = DB::table('fin_daily_reconciliations')->insertGetId([
            'school_id'            => $schoolId,
            'cashier_id'           => $actor?->id,
            'reconcile_date'       => $date,
            'system_cash_total'    => number_format($cashScaled / 100, 2, '.', ''),
            'system_digital_total' => number_format($digitalScaled / 100, 2, '.', ''),
            'counted_cash_total'   => number_format($countedScaled / 100, 2, '.', ''),
            'discrepancy'          => number_format($diffScaled / 100, 2, '.', ''),
            'notes'                => $data['notes'] ?? null,
            'status'               => $status,
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);

        $this->audit->record('reconciliation.closed', 'reconciliation', $date, null, ['status' => $status, 'discrepancy' => number_format($diffScaled / 100, 2, '.', '')], $actor, $request->ip(), $schoolId, $request->attributes->get('request_id'));

        $row = DB::table('fin_daily_reconciliations')->where('id', $id)->first();
        $row->system_cash_total = $this->payments->decimalString($row->system_cash_total);
        $row->system_digital_total = $this->payments->decimalString($row->system_digital_total);
        $row->counted_cash_total = $this->payments->decimalString($row->counted_cash_total);
        $row->discrepancy = $this->payments->decimalString($row->discrepancy);

        return response()->json(['data' => $row], 201);
    }

    public function reportsSummary(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $billed = (float) DB::table('fin_invoices')->where('school_id', $schoolId)->where('status', '!=', 'voided')->sum('total_amount');
        $collected = (float) DB::table('fin_payments')->where('school_id', $schoolId)->sum('amount_paid');
        $refunded = (float) DB::table('fin_adjustments')->where('school_id', $schoolId)->where('status', 'approved')->where('type', 'refund')->sum('amount');
        $expenses = (float) DB::table('fin_expenses')->where('school_id', $schoolId)->whereIn('status', ['approved', 'disbursed'])->sum('amount');
        $outstanding = (float) DB::table('fin_invoices')->where('school_id', $schoolId)->whereNotIn('status', ['paid', 'voided'])->sum('balance_due');

        return response()->json([
            'data' => [
                'currency'          => 'ETB',
                'total_billed'      => number_format($billed, 2, '.', ''),
                'total_collected'   => number_format($collected, 2, '.', ''),
                'total_refunded'    => number_format($refunded, 2, '.', ''),
                'net_collected'     => number_format($collected - $refunded, 2, '.', ''),
                'total_outstanding' => number_format($outstanding, 2, '.', ''),
                'total_expenses'    => number_format($expenses, 2, '.', ''),
                'net_surplus'       => number_format(($collected - $refunded) - $expenses, 2, '.', ''),
            ],
        ]);
    }

    public function reportsCashbook(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $query = DB::table('fin_payments')
            ->join('fin_invoices', 'fin_payments.invoice_id', '=', 'fin_invoices.id')
            ->join('stu_students', 'fin_payments.student_id', '=', 'stu_students.id')
            ->leftJoin('fin_receipts', 'fin_receipts.payment_id', '=', 'fin_payments.id')
            ->where('fin_payments.school_id', $schoolId)
            ->select('fin_receipts.receipt_no', 'fin_payments.payment_date', 'fin_payments.payment_method', 'fin_payments.reference_no', 'fin_payments.amount_paid', 'fin_invoices.invoice_no', 'stu_students.full_name as student_name')
            ->orderByDesc('fin_payments.payment_date')
            ->orderByDesc('fin_payments.id');

        if ($from = $request->query('from')) {
            $query->whereDate('fin_payments.payment_date', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('fin_payments.payment_date', '<=', $to);
        }

        return response()->json(['data' => $query->get()]);
    }
}
