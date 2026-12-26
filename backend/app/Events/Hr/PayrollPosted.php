<?php

namespace App\Events\Hr;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event contract stub for Group 4's published domain event: hr.payroll.posted.
 * Contains ONLY aggregate run totals & department breakdown — NEVER individual payslips.
 * Group 4 owns emission; Group 5 subscribes via RecordPayrollExpenseListener.
 */
class PayrollPosted
{
    use Dispatchable, SerializesModels;

    public const EVENT_NAME = 'hr.payroll.posted';

    /**
     * @param array<int, array{department_id:int, amount:string}> $departmentTotals
     */
    public function __construct(
        public int $schoolId,
        public string $runNo,
        public string $periodStart,
        public string $periodEnd,
        public string $totalNet,
        public array $departmentTotals = []
    ) {}
}
