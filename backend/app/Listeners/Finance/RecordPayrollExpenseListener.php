<?php

namespace App\Listeners\Finance;

use App\Events\Hr\PayrollPosted;
use App\Services\Finance\AuditLogService;
use Illuminate\Support\Facades\DB;

/**
 * Group 5 listener for Group 4's `hr.payroll.posted` domain event.
 * Creates idempotent `source = 'payroll'` expense entries inside fin_expenses
 * using ONLY aggregate totals (never individual payslips).
 */
class RecordPayrollExpenseListener
{
    public function __construct(private AuditLogService $audit) {}

    public function handle(PayrollPosted $event): void
    {
        DB::transaction(function () use ($event) {
            // Idempotency guard: replay of the same payroll run_no must never double-post
            if (DB::table('fin_expenses')
                ->where('source', 'payroll')
                ->where('source_ref_id', $event->runNo)
                ->exists()) {
                return;
            }

            $departmentId = $event->departmentTotals[0]['department_id']
                ?? DB::table('plt_departments')
                    ->where('school_id', $event->schoolId)
                    ->where('code', 'DEPT-ADM')
                    ->value('id')
                ?? DB::table('plt_departments')
                    ->where('school_id', $event->schoolId)
                    ->value('id');

            if (!$departmentId) {
                return;
            }

            $amount = number_format(round((float) $event->totalNet, 2), 2, '.', '');
            $voucher = 'PV-' . now()->format('Y') . '-' . str_pad((string) (313 + DB::table('fin_expenses')->whereNotNull('voucher_no')->count()), 4, '0', STR_PAD_LEFT);

            DB::table('fin_expenses')->insert([
                'school_id'     => $event->schoolId,
                'voucher_no'    => $voucher,
                'department_id' => $departmentId,
                'category'      => 'Salary / Payroll',
                'description'   => "Aggregate payroll run {$event->runNo} ({$event->periodStart} to {$event->periodEnd})",
                'amount'        => $amount,
                'expense_date'  => $event->periodEnd,
                'source'        => 'payroll',
                'source_ref_id' => $event->runNo,
                'status'        => 'approved',
                'approved_at'   => now(),
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            $this->audit->record(
                'payroll.expense_posted',
                'expense',
                $voucher,
                null,
                ['run_no' => $event->runNo, 'amount' => $amount, 'source' => 'payroll'],
                (object) ['id' => null, 'school_id' => $event->schoolId, 'name' => 'HR Payroll Event', 'role' => 'system'],
                null,
                $event->schoolId
            );
        });
    }
}
