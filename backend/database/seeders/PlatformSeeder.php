<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Group 1 Seeder — Shared platform reference spine, RBAC permissions,
 * all 14 standardized roles, academic year/terms/holidays, departments, and demo users.
 */
class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('plt_schools')->exists()) {
            return;
        }

        $schoolId = DB::table('plt_schools')->insertGetId([
            'name'       => 'Wachemo Model Secondary & Preparatory School',
            'motto'      => 'Knowledge, Integrity and Service',
            'address'    => 'Hossana, Hadiya Zone, Ethiopia',
            'city'       => 'Hossana',
            'woreda'     => 'Hossana Town',
            'phone'      => '+251 46 555 1234',
            'email'      => 'info@school.edu.et',
            'tin_number' => '0012345678',
            'locale'     => 'en',
            'timezone'   => 'Africa/Addis_Ababa',
            'currency'   => 'ETB',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('plt_campuses')->insert([
            'school_id'  => $schoolId,
            'name'       => 'Main Campus — Hossana',
            'address'    => 'Hossana, Hadiya Zone',
            'is_main'    => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('plt_settings')->insert([
            'school_id'             => $schoolId,
            'academic_year'         => '2026/2027',
            'current_term'          => 'Term 1',
            'invoice_prefix'        => 'INV-2026-',
            'receipt_prefix'        => 'RCPT-2026-',
            'date_format'           => 'YYYY-MM-DD',
            'grading_defaults_json' => json_encode(['pass_mark' => 50, 'scale' => 'A-F']),
            'created_at'            => now(),
            'updated_at'            => now(),
        ]);

        // Academic year, terms & Ethiopian/Gregorian holidays
        $yearId = DB::table('plt_academic_years')->insertGetId([
            'school_id'            => $schoolId,
            'name'                 => '2026/2027',
            'ethiopian_year'       => '2019 E.C.',
            'start_date'           => '2026-09-14',
            'end_date'             => '2027-07-02',
            'promotion_start_date' => '2027-06-20',
            'promotion_end_date'   => '2027-07-15',
            'status'               => 'open',
            'is_active'            => true,
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);

        DB::table('plt_terms')->insert([
            ['school_id' => $schoolId, 'academic_year_id' => $yearId, 'name' => 'Term 1', 'start_date' => '2026-09-14', 'end_date' => '2027-01-29', 'is_current' => true, 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'academic_year_id' => $yearId, 'name' => 'Term 2', 'start_date' => '2027-02-08', 'end_date' => '2027-07-02', 'is_current' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('plt_holidays')->insert([
            ['school_id' => $schoolId, 'academic_year_id' => $yearId, 'holiday_date' => '2026-09-11', 'title' => 'Enkutatash (Ethiopian New Year)', 'calendar' => 'ethiopian', 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'academic_year_id' => $yearId, 'holiday_date' => '2026-09-27', 'title' => 'Meskel', 'calendar' => 'ethiopian', 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'academic_year_id' => $yearId, 'holiday_date' => '2027-01-07', 'title' => 'Genna (Ethiopian Christmas)', 'calendar' => 'ethiopian', 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolId, 'academic_year_id' => $yearId, 'holiday_date' => '2027-01-19', 'title' => 'Timket (Epiphany)', 'calendar' => 'ethiopian', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Shared reference departments
        $departments = [
            ['code' => 'DEPT-ACA', 'name' => 'Academics'],
            ['code' => 'DEPT-TRN', 'name' => 'Transport'],
            ['code' => 'DEPT-MNT', 'name' => 'Maintenance'],
            ['code' => 'DEPT-ICT', 'name' => 'ICT & Laboratories'],
            ['code' => 'DEPT-ADM', 'name' => 'Administration'],
        ];
        foreach ($departments as $d) {
            DB::table('plt_departments')->insert([
                'school_id'  => $schoolId,
                'code'       => $d['code'],
                'name'       => $d['name'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Canonical permissions across Groups 1–8
        $permissions = [
            // G1 Platform
            ['key' => 'school:read', 'group_name' => 'platform', 'description' => 'Read school profile & academic calendar'],
            ['key' => 'school:manage', 'group_name' => 'platform', 'description' => 'Manage school profile & settings'],
            ['key' => 'year:manage', 'group_name' => 'platform', 'description' => 'Manage academic years, terms & holidays'],
            ['key' => 'users:write', 'group_name' => 'platform', 'description' => 'Create and manage user accounts'],
            ['key' => 'roles:manage', 'group_name' => 'platform', 'description' => 'Manage roles and permissions'],
            ['key' => 'sessions:revoke', 'group_name' => 'platform', 'description' => 'Revoke any active user session'],
            // G2 Students
            ['key' => 'students:read', 'group_name' => 'students', 'description' => 'View student profiles (no health/discipline)'],
            ['key' => 'students:write', 'group_name' => 'students', 'description' => 'Create and update student profiles'],
            ['key' => 'students:admit', 'group_name' => 'students', 'description' => 'Admit and register applicants'],
            ['key' => 'students:promote', 'group_name' => 'students', 'description' => 'Promote or repeat students'],
            ['key' => 'students:sensitive', 'group_name' => 'students', 'description' => 'Access restricted health & discipline records'],
            // G3 Academics
            ['key' => 'subjects:write', 'group_name' => 'academics', 'description' => 'Manage curriculum & subjects'],
            ['key' => 'timetable:write', 'group_name' => 'academics', 'description' => 'Manage class timetables'],
            ['key' => 'attendance:mark', 'group_name' => 'academics', 'description' => 'Mark daily student attendance'],
            ['key' => 'marks:enter', 'group_name' => 'academics', 'description' => 'Enter draft marks for assigned sections'],
            ['key' => 'marks:publish', 'group_name' => 'academics', 'description' => 'Approve and publish marks'],
            ['key' => 'reportcards:generate', 'group_name' => 'academics', 'description' => 'Generate student report cards'],
            // G4 HR
            ['key' => 'hr:read', 'group_name' => 'hr', 'description' => 'Read staff directory (no salaries)'],
            ['key' => 'hr:write', 'group_name' => 'hr', 'description' => 'Manage staff records'],
            ['key' => 'hr:leave:approve', 'group_name' => 'hr', 'description' => 'Approve staff leave'],
            ['key' => 'hr:payroll', 'group_name' => 'hr', 'description' => 'Manage payroll and view payslips'],
            // G5 Finance
            ['key' => 'finance:read', 'group_name' => 'finance', 'description' => 'View invoices, payments, budgets & reports'],
            ['key' => 'finance:write', 'group_name' => 'finance', 'description' => 'General finance write permission'],
            ['key' => 'finance:invoice', 'group_name' => 'finance', 'description' => 'Manage fee structures & batch billing'],
            ['key' => 'finance:collect', 'group_name' => 'finance', 'description' => 'Collect payments & issue receipts'],
            ['key' => 'finance:expense', 'group_name' => 'finance', 'description' => 'Submit operating expenses'],
            ['key' => 'finance:approve', 'group_name' => 'finance', 'description' => 'Approve expenses, scholarships & refunds'],
            ['key' => 'finance:refund', 'group_name' => 'finance', 'description' => 'Request refunds & adjustments'],
            ['key' => 'finance:report', 'group_name' => 'finance', 'description' => 'Generate financial reports'],
            ['key' => 'finance:audit', 'group_name' => 'finance', 'description' => 'Read local financial audit trail'],
            ['key' => 'finance:statement:own', 'group_name' => 'finance', 'description' => 'View own or linked child fee statement'],
            // G6 Portals
            ['key' => 'portal:parent', 'group_name' => 'portals', 'description' => 'Access parent self-service portal'],
            ['key' => 'portal:student', 'group_name' => 'portals', 'description' => 'Access student self-service portal'],
            ['key' => 'portal:teacher', 'group_name' => 'portals', 'description' => 'Access teacher self-service portal'],
            ['key' => 'announce:write', 'group_name' => 'portals', 'description' => 'Publish school announcements'],
            // G7 Operations
            ['key' => 'library:manage', 'group_name' => 'operations', 'description' => 'Manage library catalogue & loans'],
            ['key' => 'assets:manage', 'group_name' => 'operations', 'description' => 'Manage inventory & assets'],
            ['key' => 'rooms:manage', 'group_name' => 'operations', 'description' => 'Manage classrooms & facilities'],
            ['key' => 'transport:manage', 'group_name' => 'operations', 'description' => 'Manage school transport routes'],
            // G8 Tech Ops
            ['key' => 'reports:read', 'group_name' => 'tech', 'description' => 'View school-wide reports'],
            ['key' => 'audit:read', 'group_name' => 'tech', 'description' => 'View cross-system append-only audit trail'],
            ['key' => 'backup:run', 'group_name' => 'tech', 'description' => 'Run and verify database backups'],
            ['key' => 'ops:read', 'group_name' => 'tech', 'description' => 'View system health & monitoring logs'],
        ];

        $permIds = [];
        foreach ($permissions as $p) {
            $permIds[$p['key']] = DB::table('plt_permissions')->insertGetId([
                ...$p,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Exact 14 standard role strings from SSE-LARAVEL-v1.3
        $allPermKeys = array_keys($permIds);
        $roleMatrix = [
            'super_admin'      => ['name' => 'Super Administrator', 'perms' => $allPermKeys],
            'school_admin'     => ['name' => 'School Administrator', 'perms' => array_values(array_diff($allPermKeys, ['students:sensitive', 'hr:payroll']))],
            'principal'        => ['name' => 'Principal', 'perms' => ['school:read', 'year:manage', 'students:read', 'students:promote', 'students:sensitive', 'attendance:mark', 'marks:publish', 'reportcards:generate', 'hr:read', 'hr:leave:approve', 'finance:read', 'finance:approve', 'finance:report', 'finance:audit', 'announce:write', 'reports:read', 'audit:read', 'ops:read']],
            'registrar'        => ['name' => 'Registrar', 'perms' => ['school:read', 'students:read', 'students:write', 'students:admit', 'students:promote', 'reportcards:generate', 'reports:read']],
            'teacher'          => ['name' => 'Teacher', 'perms' => ['school:read', 'students:read', 'attendance:mark', 'marks:enter', 'portal:teacher']],
            'cashier'          => ['name' => 'Cashier', 'perms' => ['school:read', 'students:read', 'finance:read', 'finance:collect']],
            'accountant'       => ['name' => 'Accountant / Bursar', 'perms' => ['school:read', 'students:read', 'finance:read', 'finance:write', 'finance:invoice', 'finance:collect', 'finance:expense', 'finance:refund', 'finance:report']],
            'finance_director' => ['name' => 'Finance Director', 'perms' => ['school:read', 'students:read', 'finance:read', 'finance:write', 'finance:invoice', 'finance:expense', 'finance:approve', 'finance:refund', 'finance:report', 'finance:audit', 'reports:read', 'audit:read']],
            'school_auditor'   => ['name' => 'School Auditor (Read-Only)', 'perms' => ['school:read', 'finance:read', 'finance:audit', 'finance:report', 'reports:read', 'audit:read']],
            'librarian'        => ['name' => 'Librarian', 'perms' => ['school:read', 'students:read', 'library:manage']],
            'nurse'            => ['name' => 'School Nurse', 'perms' => ['school:read', 'students:read', 'students:sensitive']],
            'student'          => ['name' => 'Student', 'perms' => ['school:read', 'portal:student', 'finance:statement:own']],
            'parent'           => ['name' => 'Parent / Guardian', 'perms' => ['school:read', 'portal:parent', 'finance:statement:own']],
            'support_staff'    => ['name' => 'Support Staff', 'perms' => ['school:read', 'assets:manage', 'rooms:manage', 'transport:manage']],
        ];

        foreach ($roleMatrix as $key => $meta) {
            $roleId = DB::table('plt_roles')->insertGetId([
                'school_id'   => $schoolId,
                'key'         => $key,
                'name'        => $meta['name'],
                'description' => $meta['name'] . ' system role',
                'is_system'   => true,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            foreach (array_unique($meta['perms']) as $permKey) {
                DB::table('plt_role_permissions')->insert([
                    'role_id'       => $roleId,
                    'permission_id' => $permIds[$permKey],
                ]);
            }
        }

        // Standardized demo seed accounts matching SSE-LARAVEL-v1.3
        $demoPassword = env('SEED_DEMO_PASSWORD', 'ChangeMe123!');
        $users = [
            ['name' => 'Admin User', 'email' => 'admin@school.edu.et', 'role' => 'school_admin', 'linked_student_id' => null],
            ['name' => 'Dr. Mesfin Tadesse', 'email' => 'principal@school.edu.et', 'role' => 'principal', 'linked_student_id' => null],
            ['name' => 'Rahel Gizaw', 'email' => 'registrar@school.edu.et', 'role' => 'registrar', 'linked_student_id' => null],
            ['name' => 'Yonas Mekuria', 'email' => 'teacher@school.edu.et', 'role' => 'teacher', 'linked_student_id' => null],
            ['name' => 'Tigist Alemu', 'email' => 'cashier@school.edu.et', 'role' => 'cashier', 'linked_student_id' => null],
            ['name' => 'Abebe Kebede', 'email' => 'accountant@school.edu.et', 'role' => 'accountant', 'linked_student_id' => null],
            ['name' => 'Selamawit Tadesse', 'email' => 'director@school.edu.et', 'role' => 'finance_director', 'linked_student_id' => null],
            ['name' => 'Dereje Worku', 'email' => 'auditor@school.edu.et', 'role' => 'school_auditor', 'linked_student_id' => null],
            ['name' => 'Bethlehem Tesfaye', 'email' => 'librarian@school.edu.et', 'role' => 'librarian', 'linked_student_id' => null],
            ['name' => 'Sr. Almaz Bekele', 'email' => 'nurse@school.edu.et', 'role' => 'nurse', 'linked_student_id' => null],
            ['name' => 'Biniam Hailemariam', 'email' => 'student@school.edu.et', 'role' => 'student', 'linked_student_id' => 1],
            ['name' => 'Hailemariam Bekele', 'email' => 'parent@school.edu.et', 'role' => 'parent', 'linked_student_id' => 1],
            ['name' => 'Dawit Alemu', 'email' => 'support@school.edu.et', 'role' => 'support_staff', 'linked_student_id' => null],
        ];

        foreach ($users as $u) {
            DB::table('users')->insert([
                'school_id'         => $schoolId,
                'name'              => $u['name'],
                'email'             => $u['email'],
                'role'              => $u['role'],
                'locale'            => 'en',
                'linked_student_id' => $u['linked_student_id'],
                'failed_attempts'   => 0,
                'locked_until'      => null,
                'mfa_enabled'       => false,
                'status'            => 'active',
                'password'          => Hash::make($demoPassword),
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }
    }
}
