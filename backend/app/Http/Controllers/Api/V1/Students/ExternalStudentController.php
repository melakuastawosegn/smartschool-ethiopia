<?php

namespace App\Http\Controllers\Api\V1\Students;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Isolated read-only External APIs exposed by Group 2 to G3, G5, G6, G7, G8.
 * Child protection rule: health and discipline records are NEVER returned here.
 */
class ExternalStudentController extends Controller
{
    public function students(Request $request)
    {
        $schoolId = (int) ($request->header('X-School-Id') ?: (DB::table('plt_schools')->value('id') ?? 1));
        $rows = DB::table('stu_students')
            ->where('school_id', $schoolId)
            ->whereNull('deleted_at')
            ->select('id', 'admission_no', 'full_name', 'grade_level', 'section', 'status', 'enrollment_date')
            ->orderBy('full_name')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Active student directory retrieved.',
            'data'    => $rows,
            'meta'    => ['requestId' => $request->header('X-Request-Id')],
            'error'   => null,
        ]);
    }

    public function guardianStudents(Request $request, int $userId)
    {
        $students = DB::table('stu_guardians')
            ->join('stu_guardian_student', 'stu_guardians.id', '=', 'stu_guardian_student.guardian_id')
            ->join('stu_students', 'stu_students.id', '=', 'stu_guardian_student.student_id')
            ->where('stu_guardians.user_id', $userId)
            ->whereNull('stu_students.deleted_at')
            ->select('stu_students.id', 'stu_students.admission_no', 'stu_students.full_name', 'stu_students.grade_level', 'stu_students.section', 'stu_guardian_student.is_primary_billing')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Guardian linked students retrieved.',
            'data'    => $students,
            'meta'    => ['requestId' => $request->header('X-Request-Id')],
            'error'   => null,
        ]);
    }
}
