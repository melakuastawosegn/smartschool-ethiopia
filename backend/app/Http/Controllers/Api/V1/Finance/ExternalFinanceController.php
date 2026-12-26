<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Isolated External APIs exposed by Group 5 when OTHER groups request data.
 * Never returns student health or discipline data.
 */
class ExternalFinanceController extends Controller
{
    public function dashboardSummary()
    {
        $collected = (float) DB::table('fin_payments')->sum('amount_paid');
        $outstanding = (float) DB::table('fin_invoices')->whereNotIn('status', ['paid', 'voided'])->sum('balance_due');
        $overdueCount = DB::table('fin_invoices')->where('status', 'overdue')->count();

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
        $student = DB::table('stu_students')->where('id', $studentId)->whereNull('deleted_at')->first();
        if (!$student) {
            return response()->json(['message' => 'Student not found.'], 404);
        }

        $balance = (float) DB::table('fin_invoices')
            ->where('student_id', $studentId)
            ->whereNotIn('status', ['voided'])
            ->sum('balance_due');

        $overdueCount = DB::table('fin_invoices')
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
        $actor = $request->attributes->get('auth_actor');
        // Enforce split `student` / `parent` roles can only view their own linked student
        if (in_array($actor?->role ?? '', ['student', 'parent'], true)) {
            $linkedId = $actor->linked_student_id ?? null;
            if ($linkedId === null || (int) $linkedId !== $studentId) {
                return response()->json(['message' => 'Forbidden: cannot view another student statement.'], 403);
            }
        }

        $student = DB::table('stu_students')
            ->where('id', $studentId)
            ->whereNull('deleted_at')
            ->select('id', 'full_name', 'admission_no', 'grade_level')
            ->first();

        if (!$student) {
            return response()->json(['message' => 'Student not found.'], 404);
        }

        $invoices = DB::table('fin_invoices')->where('student_id', $studentId)->orderByDesc('id')->get();
        $payments = DB::table('fin_payments')
            ->leftJoin('fin_receipts', 'fin_receipts.payment_id', '=', 'fin_payments.id')
            ->where('fin_payments.student_id', $studentId)
            ->select('fin_payments.amount_paid', 'fin_payments.payment_method', 'fin_payments.payment_date', 'fin_payments.reference_no', 'fin_receipts.receipt_no')
            ->orderByDesc('fin_payments.id')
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
        $receipt = DB::table('fin_receipts')
            ->join('fin_payments', 'fin_receipts.payment_id', '=', 'fin_payments.id')
            ->join('fin_invoices', 'fin_payments.invoice_id', '=', 'fin_invoices.id')
            ->join('stu_students', 'fin_payments.student_id', '=', 'stu_students.id')
            ->where('fin_receipts.receipt_no', $receiptNo)
            ->select('fin_receipts.receipt_no', 'fin_receipts.verification_hash', 'fin_receipts.issued_at', 'fin_payments.amount_paid', 'fin_payments.payment_method', 'fin_payments.reference_no', 'fin_payments.payment_date', 'fin_invoices.invoice_no', 'stu_students.full_name as student_name')
            ->first();

        if (!$receipt) {
            return response()->json(['message' => 'Receipt not found.'], 404);
        }

        return response()->json(['data' => $receipt]);
    }

    public function payrollExpenseStatus(string $runId)
    {
        $expense = DB::table('fin_expenses')->where('source', 'payroll')->where('source_ref_id', $runId)->first();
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
        $expense = DB::table('fin_expenses')->where('source_ref_id', $sourceRefId)->first();
        $invoice = DB::table('fin_invoices')->where('source_ref_id', $sourceRefId)->first();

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
        $totalBilled = (float) DB::table('fin_invoices')->where('status', '!=', 'voided')->sum('total_amount');
        $totalCollected = (float) DB::table('fin_payments')->sum('amount_paid');
        $totalExpenses = (float) DB::table('fin_expenses')->whereIn('status', ['approved', 'disbursed'])->sum('amount');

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
