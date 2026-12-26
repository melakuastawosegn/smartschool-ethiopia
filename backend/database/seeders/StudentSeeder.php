<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Group 2 Seeder — Student master spine, guardians, and restricted records.
 */
class StudentSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('stu_students')->exists()) {
            return;
        }

        $schoolId = (int) DB::table('plt_schools')->value('id');
        $studentUserId = DB::table('users')->where('email', 'student@school.edu.et')->value('id');
        $parentUserId = DB::table('users')->where('email', 'parent@school.edu.et')->value('id');

        $students = [
            ['admission_no' => 'STU-2026-1042', 'user_id' => $studentUserId, 'first_name' => 'Biniam', 'last_name' => 'Hailemariam', 'full_name' => 'Biniam Hailemariam', 'sex' => 'M', 'grade_level' => 'Grade 10', 'section' => '10-A', 'guardian_name' => 'Hailemariam Bekele', 'guardian_phone' => '+251911248910', 'guardian_user_id' => $parentUserId],
            ['admission_no' => 'STU-2026-1089', 'user_id' => null, 'first_name' => 'Hanna', 'last_name' => 'Mekonnen', 'full_name' => 'Hanna Mekonnen', 'sex' => 'F', 'grade_level' => 'Grade 8', 'section' => '8-B', 'guardian_name' => 'Mekonnen Desta', 'guardian_phone' => '+251911673402', 'guardian_user_id' => null],
            ['admission_no' => 'STU-2026-1124', 'user_id' => null, 'first_name' => 'Dawit', 'last_name' => 'Tadesse', 'full_name' => 'Dawit Tadesse', 'sex' => 'M', 'grade_level' => 'Grade 12', 'section' => '12-A', 'guardian_name' => 'Tadesse Worku', 'guardian_phone' => '+251912889114', 'guardian_user_id' => null],
            ['admission_no' => 'STU-2026-1156', 'user_id' => null, 'first_name' => 'Kidist', 'last_name' => 'Girma', 'full_name' => 'Kidist Girma', 'sex' => 'F', 'grade_level' => 'Grade 4', 'section' => '4-A', 'guardian_name' => 'Girma Assefa', 'guardian_phone' => '+251913405772', 'guardian_user_id' => null],
        ];

        $studentIds = [];
        foreach ($students as $s) {
            $studentId = DB::table('stu_students')->insertGetId([
                'school_id'       => $schoolId,
                'user_id'         => $s['user_id'],
                'admission_no'    => $s['admission_no'],
                'first_name'      => $s['first_name'],
                'middle_name'     => null,
                'last_name'       => $s['last_name'],
                'full_name'       => $s['full_name'],
                'sex'             => $s['sex'],
                'grade_level'     => $s['grade_level'],
                'section'         => $s['section'],
                'status'          => 'active',
                'enrollment_date' => '2026-09-14',
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
            $studentIds[] = $studentId;

            $guardianId = DB::table('stu_guardians')->insertGetId([
                'school_id'  => $schoolId,
                'user_id'    => $s['guardian_user_id'],
                'full_name'  => $s['guardian_name'],
                'relation'   => 'Parent',
                'phone'      => $s['guardian_phone'],
                'email'      => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('stu_guardian_student')->insert([
                'guardian_id'        => $guardianId,
                'student_id'         => $studentId,
                'is_primary_billing' => true,
            ]);
        }

        // Sample restricted health & discipline rows (NEVER leaked on generic/finance routes)
        DB::table('stu_health_records')->insert([
            'school_id'         => $schoolId,
            'student_id'        => $studentIds[0],
            'blood_group'       => 'O+',
            'allergies'         => 'Penicillin',
            'emergency_contact' => '+251911248910',
            'notes'             => 'Confidential medical note — requires students:sensitive.',
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        DB::table('stu_discipline_incidents')->insert([
            'school_id'     => $schoolId,
            'student_id'    => $studentIds[0],
            'incident_date' => '2026-11-03',
            'severity'      => 'low',
            'summary'       => 'Confidential tardiness warning — requires students:sensitive.',
            'action_taken'  => 'Verbal counseling',
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);
    }
}
