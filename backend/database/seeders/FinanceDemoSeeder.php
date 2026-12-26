<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Group 5 Seeder — Seeds ONLY fin_* tables using shared plt_* and stu_* IDs.
 */
class FinanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('fin_fee_structures')->exists()) {
            return;
        }

        $schoolId = (int) DB::table('plt_schools')->value('id');
        $deptIds = DB::table('plt_departments')->where('school_id', $schoolId)->pluck('id', 'code');
        $studentIds = DB::table('stu_students')->where('school_id', $schoolId)->orderBy('id')->pluck('id')->all();

        // Budgets (80% warning / 100% hard limit)
        DB::table('fin_budgets')->insert([
            ['school_id' => $schoolId, 'academic_year' => '2026/2027', 'department_id' => $deptIds['DEPT-ACA'], 'planned_amount' => '850000.00', 'actual_amount' => '612400.00', 'warning_pct' => 80, 'limit_pct' => 100, 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'academic_year' => '2026/2027', 'department_id' => $deptIds['DEPT-TRN'], 'planned_amount' => '620000.00', 'actual_amount' => '545600.00', 'warning_pct' => 80, 'limit_pct' => 100, 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'academic_year' => '2026/2027', 'department_id' => $deptIds['DEPT-MNT'], 'planned_amount' => '320000.00', 'actual_amount' => '320000.00', 'warning_pct' => 80, 'limit_pct' => 100, 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'academic_year' => '2026/2027', 'department_id' => $deptIds['DEPT-ICT'], 'planned_amount' => '450000.00', 'actual_amount' => '318000.00', 'warning_pct' => 80, 'limit_pct' => 100, 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'academic_year' => '2026/2027', 'department_id' => $deptIds['DEPT-ADM'], 'planned_amount' => '540000.00', 'actual_amount' => '389500.00', 'warning_pct' => 80, 'limit_pct' => 100, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Fee Structures
        $feeId = DB::table('fin_fee_structures')->insertGetId([
            'school_id'        => $schoolId,
            'code'             => 'FS-2026-01',
            'academic_year'    => '2026/2027',
            'grade_level'      => 'Grade 9 - Grade 10',
            'tuition_fee'      => '19000.00',
            'registration_fee' => '1500.00',
            'exam_fee'         => '1000.00',
            'lab_fee'          => '1400.00',
            'sports_fee'       => '400.00',
            'transport_fee'    => '4000.00',
            'total_base'       => '27300.00',
            'status'           => 'active',
            'student_count'    => 192,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        // Sample Scholarship
        DB::table('fin_scholarships')->insert([
            'school_id'     => $schoolId,
            'code'          => 'SCH-001',
            'student_id'    => $studentIds[1],
            'academic_year' => '2026/2027',
            'type'          => 'sibling',
            'discount_type' => 'percent',
            'value'         => '10.00',
            'reason'        => 'Second enrolled sibling discount',
            'status'        => 'approved',
            'approved_at'   => now(),
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        // Sample Invoices
        DB::table('fin_invoices')->insert([
            ['school_id' => $schoolId, 'invoice_no' => 'INV-2026-00411', 'student_id' => $studentIds[0], 'fee_structure_id' => $feeId, 'academic_year' => '2026/2027', 'term' => 'Term 1', 'subtotal' => '25800.00', 'discount_amount' => '0.00', 'total_amount' => '25800.00', 'paid_amount' => '0.00', 'balance_due' => '25800.00', 'due_date' => '2027-01-15', 'status' => 'issued', 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'invoice_no' => 'INV-2026-00412', 'student_id' => $studentIds[1], 'fee_structure_id' => $feeId, 'academic_year' => '2026/2027', 'term' => 'Term 1', 'subtotal' => '22500.00', 'discount_amount' => '2250.00', 'total_amount' => '20250.00', 'paid_amount' => '12000.00', 'balance_due' => '8250.00', 'due_date' => '2027-01-20', 'status' => 'partially_paid', 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'invoice_no' => 'INV-2026-00413', 'student_id' => $studentIds[2], 'fee_structure_id' => $feeId, 'academic_year' => '2026/2027', 'term' => 'Term 1', 'subtotal' => '29000.00', 'discount_amount' => '0.00', 'total_amount' => '29000.00', 'paid_amount' => '14500.00', 'balance_due' => '14500.00', 'due_date' => '2026-10-20', 'status' => 'overdue', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Sample Expenses (one pending under Maintenance which is at 100% hard limit)
        DB::table('fin_expenses')->insert([
            ['school_id' => $schoolId, 'voucher_no' => 'PV-2026-0312', 'department_id' => $deptIds['DEPT-ADM'], 'category' => 'Utilities', 'description' => 'Ethiopian Electric Utility Bill', 'amount' => '42850.00', 'expense_date' => '2026-12-22', 'source' => 'manual', 'status' => 'disbursed', 'approved_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'voucher_no' => null, 'department_id' => $deptIds['DEPT-MNT'], 'category' => 'Repair', 'description' => 'Emergency Pipe Replacement — Block B', 'amount' => '18500.00', 'expense_date' => '2026-12-23', 'source' => 'manual', 'status' => 'pending', 'approved_at' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
