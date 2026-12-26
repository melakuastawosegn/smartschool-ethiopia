<?php

namespace App\Services\Finance;

use Illuminate\Support\Facades\DB;

/**
 * Budget control enforcing the Group 5 threshold rules on fin_budgets:
 * - >= 80% utilization: warning flag
 * - > 100% utilization: hard block (cannot approve/disburse without budget revision)
 */
class BudgetService
{
    public function evaluate(int $departmentId, string|float|int $additionalAmount, string $academicYear = '2026/2027', ?int $schoolId = null): array
    {
        $query = DB::table('fin_budgets')
            ->where('department_id', $departmentId)
            ->where('academic_year', $academicYear);

        if ($schoolId !== null) {
            $query->where('school_id', $schoolId);
        }

        $budget = $query->first();

        if (!$budget) {
            return ['allowed' => true, 'warning' => false, 'utilization_pct' => 0, 'message' => 'No budget cap configured.'];
        }

        $plannedScaled = (int) round((float) $budget->planned_amount * 100);
        $actualScaled = (int) round((float) $budget->actual_amount * 100);
        $addScaled = (int) round((float) $additionalAmount * 100);
        $projectedScaled = $actualScaled + $addScaled;
        $limitScaled = (int) round($plannedScaled * ((float) $budget->limit_pct / 100));
        $warningScaled = (int) round($plannedScaled * ((float) $budget->warning_pct / 100));

        $pct = $plannedScaled > 0 ? round(($projectedScaled / $plannedScaled) * 100, 2) : 0.0;

        if ($plannedScaled > 0 && $projectedScaled > $limitScaled) {
            return [
                'allowed'         => false,
                'warning'         => true,
                'utilization_pct' => $pct,
                'remaining'       => number_format(max(0, $plannedScaled - $actualScaled) / 100, 2, '.', ''),
                'message'         => "Budget hard limit ({$budget->limit_pct}%) exceeded: projected {$pct}%.",
            ];
        }

        $isWarning = $plannedScaled > 0 && $projectedScaled >= $warningScaled;

        return [
            'allowed'         => true,
            'warning'         => $isWarning,
            'utilization_pct' => $pct,
            'remaining'       => number_format(max(0, $plannedScaled - $projectedScaled) / 100, 2, '.', ''),
            'message'         => $isWarning
                ? "Warning: department budget reaches {$pct}%."
                : 'Within budget threshold.',
        ];
    }
}
