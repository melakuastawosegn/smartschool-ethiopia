<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Isolated External APIs exposed by Group 5 when OTHER groups request data:
 * - G1: Dashboard KPI summary
 * - G2 / G3: Student finance clearance status (balance = 0 check)
 * - G4: Payroll expense posting confirmation
 * - G6: Student statement & receipt verification for Parent/Student Portals
 * - G7: Chargeable item / PO billing status
 * - G8: Aggregate summary reports
 */
class ExternalFinanceController extends Controller
{
    public function dashboardSummary()
    {
        $collected = (float) DB::table('payments')->sum('amount_paid');
        $outstanding = (float) DB::table('invoices')->whereNotIn('status', ['paid', 'voided'])->sum('balance_due');
        $overdueCount = DB::table('invoices')->where('status', 'overdue')->count();

        return response()->json([
            'data' => [
                'total_collected'   => number_format($collected, 2, '.', ''),
                'total_outstanding' => number_format($outstanding, 2, '.', ''),
                'overdue_count'     => $overdueCount,
                'currency'          => 'ETB',
            ],
        ]);
    }

    public function studentClearance(int $studentId)
    {
        $student = DB::table('students')->where('id', $studentId)->first();
        if (!$student) {
            return response()->json(['message' => 'Student not found.'], 404);
        }

        $balance = (float) DB::table('invoices')
            ->where('student_id', $studentId)
            ->whereNotIn('status', ['voided'])
            ->sum('balance_due');

        $overdueCount = DB::table('invoices')
            ->where('student_id', $studentId)
            ->where('status', 'overdue')
            ->count();

        return response()->json([
            'data' => [
                'student_id'                => $studentId,
                'is_cleared'                => $balance <= 0.0,
                'total_outstanding_balance' => number_format($balance, 2, '.', ''),
                'overdue_invoice_count'     => $overdueCount,
                'currency'                  => 'ETB',
                'checked_at'                => now()->toIso8601String(),
            ],
        ]);
    }

    public function studentStatement(Request $request, int $studentId)
    {
        $actor = $request->attributes->get('finance_actor');
        // Enforce parent/student can only view their own linked student
        if (in_array($actor?->role ?? '', ['student', 'parent', 'student_parent'], true)) {
            $linkedId = $actor->linked_student_id ?? null;
            if ($linkedId !== null && (int) $linkedId !== $studentId) {
                return response()->json(['message' => 'Forbidden: cannot view another student statement.'], 403);
            }
        }

        $student = DB::table('students')->where('id', $studentId)->first();
        if (!$student) {
            return response()->json(['message' => 'Student not found.'], 404);
        }

        $invoices = DB::table('invoices')->where('student_id', $studentId)->orderByDesc('id')->get();
        $payments = DB::table('payments')
            ->leftJoin('receipts', 'receipts.payment_id', '=', 'payments.id')
            ->where('payments.student_id', $studentId)
            ->select('payments.amount_paid', 'payments.payment_method', 'payments.payment_date', 'payments.reference_no', 'receipts.receipt_no')
            ->orderByDesc('payments.id')
            ->get();

        return response()->json([
            'data' => [
                'student_id'        => $studentId,
                'student_name'      => $student->full_name,
                'currency'          => 'ETB',
                'total_billed'      => number_format((float) $invoices->sum('total_amount'), 2, '.', ''),
                'total_paid'        => number_format((float) $invoices->sum('paid_amount'), 2, '.', ''),
                'total_balance_due' => number_format((float) $invoices->sum('balance_due'), 2, '.', ''),
                'invoices'          => $invoices,
                'payments'          => $payments,
            ],
        ]);
    }

    public function receipt(string $receiptNo)
    {
        $receipt = DB::table('receipts')
            ->join('payments', 'receipts.payment_id', '=', 'payments.id')
            ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
            ->join('students', 'payments.student_id', '=', 'students.id')
            ->where('receipts.receipt_no', $receiptNo)
            ->select('receipts.receipt_no', 'receipts.verification_hash', 'receipts.issued_at', 'payments.amount_paid', 'payments.payment_method', 'payments.reference_no', 'payments.payment_date', 'invoices.invoice_no', 'students.full_name as student_name')
            ->first();

        if (!$receipt) {
            return response()->json(['message' => 'Receipt not found.'], 404);
        }

        return response()->json(['data' => $receipt]);
    }

    public function payrollExpenseStatus(string $runId)
    {
        $expense = DB::table('expenses')->where('source', 'payroll')->where('source_ref_id', $runId)->first();
        if (!$expense) {
            return response()->json(['data' => ['payroll_run_id' => $runId, 'posted' => false]], 200);
        }

        return response()->json([
            'data' => [
                'payroll_run_id' => $runId,
                'posted'         => true,
                'voucher_no'     => $expense->voucher_no,
                'status'         => $expense->status,
                'amount'         => $expense->amount,
                'posted_at'      => $expense->approved_at,
            ],
        ]);
    }

    public function externalItemStatus(string $sourceRefId)
    {
        $expense = DB::table('expenses')->where('source_ref_id', $sourceRefId)->first();
        $invoice = DB::table('invoices')->where('source_ref_id', $sourceRefId)->first();

        if ($expense) {
            return response()->json(['data' => ['source_ref_id' => $sourceRefId, 'kind' => 'expense', 'status' => $expense->status, 'voucher_no' => $expense->voucher_no]]);
        }
        if ($invoice) {
            return response()->json(['data' => ['source_ref_id' => $sourceRefId, 'kind' => 'invoice', 'status' => $invoice->status, 'invoice_no' => $invoice->invoice_no]]);
        }

        return response()->json(['data' => ['source_ref_id' => $sourceRefId, 'status' => 'not_received']]);
    }

    public function reportsSummary()
    {
        $totalBilled = (float) DB::table('invoices')->where('status', '!=', 'voided')->sum('total_amount');
        $totalCollected = (float) DB::table('payments')->sum('amount_paid');
        $totalExpenses = (float) DB::table('expenses')->whereIn('status', ['approved', 'disbursed'])->sum('amount');

        return response()->json([
            'data' => [
                'currency'        => 'ETB',
                'total_billed'    => number_format($totalBilled, 2, '.', ''),
                'total_collected' => number_format($totalCollected, 2, '.', ''),
                'total_expenses'  => number_format($totalExpenses, 2, '.', ''),
                'net_position'    => number_format($totalCollected - $totalExpenses, 2, '.', ''),
            ],
        ]);
    }
}
