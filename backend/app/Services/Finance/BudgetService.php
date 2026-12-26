<?php

namespace App\Services\Finance;

use Illuminate\Support\Facades\DB;

/**
 * Budget control enforcing the Group 5 threshold rules:
 * - >= 80% utilization: warning flag
 * - > 100% utilization: hard block (cannot approve/disburse without budget revision)
 */
class BudgetService
{
    public function evaluate(int $departmentId, float $additionalAmount, string $academicYear = '2026/2027'): array
    {
        $budget = DB::table('budgets')
            ->where('department_id', $departmentId)
            ->where('academic_year', $academicYear)
            ->first();

        if (!$budget) {
            return ['allowed' => true, 'warning' => false, 'utilization_pct' => 0, 'message' => 'No budget cap configured.'];
        }

        $planned = (float) $budget->planned_amount;
        $projected = round((float) $budget->actual_amount + $additionalAmount, 2);
        $pct = $planned > 0 ? round(($projected / $planned) * 100, 2) : 0;

        if ($pct > (float) $budget->limit_pct) {
            return [
                'allowed'         => false,
                'warning'         => true,
                'utilization_pct' => $pct,
                'remaining'       => round(max(0, $planned - (float) $budget->actual_amount), 2),
                'message'         => "Budget hard limit ({$budget->limit_pct}%) exceeded: projected {$pct}%.",
            ];
        }

        return [
            'allowed'         => true,
            'warning'         => $pct >= (float) $budget->warning_pct,
            'utilization_pct' => $pct,
            'remaining'       => round(max(0, $planned - $projected), 2),
            'message'         => $pct >= (float) $budget->warning_pct
                ? "Warning: department budget reaches {$pct}%."
                : 'Within budget threshold.',
        ];
    }
}
