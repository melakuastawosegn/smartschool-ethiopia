<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class FinanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('school_settings')->exists()) {
            return;
        }

        DB::table('school_settings')->insert([
            'school_name'    => 'Wachemo Model Secondary & Preparatory School',
            'address'        => 'Hossana, Hadiya Zone, Ethiopia',
            'phone'          => '+251 46 555 1234',
            'email'          => 'finance@wachemoschool.edu.et',
            'tin_number'     => '0012345678',
            'currency'       => 'ETB',
            'academic_year'  => '2026/2027',
            'current_term'   => 'Term 1',
            'invoice_prefix' => 'INV-2026-',
            'receipt_prefix' => 'RCPT-2026-',
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        // Seed 5 demo actor accounts (G1 reference)
        $users = [
            ['name' => 'Tigist Alemu', 'email' => 'cashier@school.edu.et', 'role' => 'cashier', 'linked_student_id' => null],
            ['name' => 'Abebe Kebede', 'email' => 'accountant@school.edu.et', 'role' => 'accountant', 'linked_student_id' => null],
            ['name' => 'Selamawit Tadesse', 'email' => 'director@school.edu.et', 'role' => 'finance_director', 'linked_student_id' => null],
            ['name' => 'Dereje Worku', 'email' => 'auditor@school.edu.et', 'role' => 'school_auditor', 'linked_student_id' => null],
            ['name' => 'Hailemariam Bekele', 'email' => 'parent@school.edu.et', 'role' => 'student_parent', 'linked_student_id' => 1],
        ];
        foreach ($users as $u) {
            DB::table('users')->insert([
                ...$u,
                'password'   => Hash::make('password123'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Departments (G4 reference)
        $depts = [
            ['code' => 'DEPT-ACA', 'name' => 'Academics'],
            ['code' => 'DEPT-TRN', 'name' => 'Transport'],
            ['code' => 'DEPT-MNT', 'name' => 'Maintenance'],
            ['code' => 'DEPT-ICT', 'name' => 'ICT & Laboratories'],
            ['code' => 'DEPT-ADM', 'name' => 'Administration'],
        ];
        foreach ($depts as $d) {
            DB::table('departments')->insert([...$d, 'created_at' => now(), 'updated_at' => now()]);
        }

        $deptIds = DB::table('departments')->pluck('id', 'code');

        // Budgets (80% warning / 100% hard limit)
        DB::table('budgets')->insert([
            ['academic_year' => '2026/2027', 'department_id' => $deptIds['DEPT-ACA'], 'planned_amount' => '850000.00', 'actual_amount' => '612400.00', 'warning_pct' => 80, 'limit_pct' => 100, 'created_at' => now(), 'updated_at' => now()],
            ['academic_year' => '2026/2027', 'department_id' => $deptIds['DEPT-TRN'], 'planned_amount' => '620000.00', 'actual_amount' => '545600.00', 'warning_pct' => 80, 'limit_pct' => 100, 'created_at' => now(), 'updated_at' => now()],
            ['academic_year' => '2026/2027', 'department_id' => $deptIds['DEPT-MNT'], 'planned_amount' => '320000.00', 'actual_amount' => '320000.00', 'warning_pct' => 80, 'limit_pct' => 100, 'created_at' => now(), 'updated_at' => now()],
            ['academic_year' => '2026/2027', 'department_id' => $deptIds['DEPT-ICT'], 'planned_amount' => '450000.00', 'actual_amount' => '318000.00', 'warning_pct' => 80, 'limit_pct' => 100, 'created_at' => now(), 'updated_at' => now()],
            ['academic_year' => '2026/2027', 'department_id' => $deptIds['DEPT-ADM'], 'planned_amount' => '540000.00', 'actual_amount' => '389500.00', 'warning_pct' => 80, 'limit_pct' => 100, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Students (G2 reference)
        $students = [
            ['admission_no' => 'STU-2026-1042', 'full_name' => 'Biniam Hailemariam', 'grade_level' => 'Grade 10', 'section' => '10-A', 'guardian_name' => 'Hailemariam Bekele', 'guardian_phone' => '+251911248910'],
            ['admission_no' => 'STU-2026-1089', 'full_name' => 'Hanna Mekonnen', 'grade_level' => 'Grade 8', 'section' => '8-B', 'guardian_name' => 'Mekonnen Desta', 'guardian_phone' => '+251911673402'],
            ['admission_no' => 'STU-2026-1124', 'full_name' => 'Dawit Tadesse', 'grade_level' => 'Grade 12', 'section' => '12-A', 'guardian_name' => 'Tadesse Worku', 'guardian_phone' => '+251912889114'],
            ['admission_no' => 'STU-2026-1156', 'full_name' => 'Kidist Girma', 'grade_level' => 'Grade 4', 'section' => '4-A', 'guardian_name' => 'Girma Assefa', 'guardian_phone' => '+251913405772'],
        ];
        foreach ($students as $s) {
            DB::table('students')->insert([...$s, 'status' => 'active', 'enrollment_date' => '2026-09-14', 'created_at' => now(), 'updated_at' => now()]);
        }

        // Fee Structures
        $feeId = DB::table('fee_structures')->insertGetId([
            'code' => 'FS-2026-01', 'academic_year' => '2026/2027', 'grade_level' => 'Grade 9 - Grade 10',
            'tuition_fee' => '19000.00', 'registration_fee' => '1500.00', 'exam_fee' => '1000.00',
            'lab_fee' => '1400.00', 'sports_fee' => '400.00', 'transport_fee' => '4000.00',
            'total_base' => '27300.00', 'status' => 'active', 'student_count' => 192,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // Sample Scholarship
        DB::table('scholarships')->insert([
            'code' => 'SCH-001', 'student_id' => 2, 'academic_year' => '2026/2027',
            'type' => 'sibling', 'discount_type' => 'percent', 'value' => '10.00',
            'reason' => 'Second enrolled sibling discount', 'status' => 'approved',
            'approved_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Sample Invoices
        DB::table('invoices')->insert([
            ['invoice_no' => 'INV-2026-00411', 'student_id' => 1, 'fee_structure_id' => $feeId, 'academic_year' => '2026/2027', 'term' => 'Term 1', 'subtotal' => '25800.00', 'discount_amount' => '0.00', 'total_amount' => '25800.00', 'paid_amount' => '0.00', 'balance_due' => '25800.00', 'due_date' => '2027-01-15', 'status' => 'issued', 'created_at' => now(), 'updated_at' => now()],
            ['invoice_no' => 'INV-2026-00412', 'student_id' => 2, 'fee_structure_id' => $feeId, 'academic_year' => '2026/2027', 'term' => 'Term 1', 'subtotal' => '22500.00', 'discount_amount' => '2250.00', 'total_amount' => '20250.00', 'paid_amount' => '12000.00', 'balance_due' => '8250.00', 'due_date' => '2027-01-20', 'status' => 'partially_paid', 'created_at' => now(), 'updated_at' => now()],
            ['invoice_no' => 'INV-2026-00413', 'student_id' => 3, 'fee_structure_id' => $feeId, 'academic_year' => '2026/2027', 'term' => 'Term 1', 'subtotal' => '29000.00', 'discount_amount' => '0.00', 'total_amount' => '29000.00', 'paid_amount' => '14500.00', 'balance_due' => '14500.00', 'due_date' => '2026-10-20', 'status' => 'overdue', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Sample Expenses (one pending under Maintenance which is at 100% hard limit!)
        DB::table('expenses')->insert([
            ['voucher_no' => 'PV-2026-0312', 'department_id' => $deptIds['DEPT-ADM'], 'category' => 'Utilities', 'description' => 'Ethiopian Electric Utility Bill', 'amount' => '42850.00', 'expense_date' => '2026-12-22', 'source' => 'manual', 'status' => 'disbursed', 'approved_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ['voucher_no' => null, 'department_id' => $deptIds['DEPT-MNT'], 'category' => 'Repair', 'description' => 'Emergency Pipe Replacement — Block B', 'amount' => '18500.00', 'expense_date' => '2026-12-23', 'source' => 'manual', 'status' => 'pending', 'approved_at' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
