<?php

namespace App\Http\Controllers\Api\V1\Students;

use App\Http\Controllers\Controller;
use App\Services\TechOps\CrossSystemAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Group 2 — Student Lifecycle & Welfare spine.
 * Enforces strict child-protection rule: health and discipline records are NEVER
 * returned on generic student endpoints — they require `students:sensitive`.
 */
class StudentController extends Controller
{
    public function __construct(private CrossSystemAuditService $audit) {}

    public function index(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $limit = min(max((int) $request->query('limit', 20), 1), 100);

        // Explicit safe column projection — NEVER selects health or discipline data
        $query = DB::table('stu_students')
            ->where('school_id', $schoolId)
            ->whereNull('deleted_at')
            ->select('id', 'school_id', 'admission_no', 'first_name', 'middle_name', 'last_name', 'full_name', 'sex', 'dob', 'grade_level', 'section', 'status', 'enrollment_date')
            ->orderBy('full_name');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($grade = $request->query('grade_level')) {
            $query->where('grade_level', $grade);
        }
        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('full_name', 'like', "%{$search}%")->orWhere('admission_no', 'like', "%{$search}%"));
        }

        $page = $query->paginate($limit);

        return response()->json([
            'success' => true,
            'message' => 'Students retrieved.',
            'data'    => $page->items(),
            'meta'    => [
                'page'      => $page->currentPage(),
                'limit'     => $page->perPage(),
                'total'     => $page->total(),
                'requestId' => $request->attributes->get('request_id'),
            ],
            'error'   => null,
        ]);
    }

    public function show(Request $request, int $id)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $student = DB::table('stu_students')
            ->where('school_id', $schoolId)
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->select('id', 'school_id', 'admission_no', 'first_name', 'middle_name', 'last_name', 'full_name', 'sex', 'dob', 'grade_level', 'section', 'status', 'enrollment_date')
            ->first();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found.',
                'data'    => null,
                'meta'    => ['requestId' => $request->attributes->get('request_id')],
                'error'   => ['code' => 'NOT_FOUND', 'details' => new \stdClass()],
            ], 404);
        }

        $guardians = DB::table('stu_guardian_student')
            ->join('stu_guardians', 'stu_guardians.id', '=', 'stu_guardian_student.guardian_id')
            ->where('stu_guardian_student.student_id', $id)
            ->select('stu_guardians.id', 'stu_guardians.full_name', 'stu_guardians.relation', 'stu_guardians.phone', 'stu_guardians.email', 'stu_guardian_student.is_primary_billing')
            ->get();

        $student->guardians = $guardians;

        return response()->json([
            'success' => true,
            'message' => 'Student profile retrieved.',
            'data'    => $student,
            'meta'    => ['requestId' => $request->attributes->get('request_id')],
            'error'   => null,
        ]);
    }

    public function healthRecord(Request $request, int $studentId)
    {
        // Route MUST be gated by permission:students:sensitive
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $record = DB::table('stu_health_records')
            ->where('school_id', $schoolId)
            ->where('student_id', $studentId)
            ->first();

        $actor = $request->attributes->get('auth_actor');
        // Audit access without logging sensitive clinical values
        $this->audit->record('G2', 'student.health_viewed', 'stu_health_records', $studentId, null, ['accessed' => true], $actor, $request->ip(), $request->attributes->get('request_id'), $schoolId);

        return response()->json([
            'success' => true,
            'message' => 'Health record retrieved.',
            'data'    => $record,
            'meta'    => ['requestId' => $request->attributes->get('request_id')],
            'error'   => null,
        ]);
    }

    public function disciplineIncidents(Request $request, int $studentId)
    {
        // Route MUST be gated by permission:students:sensitive
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $rows = DB::table('stu_discipline_incidents')
            ->where('school_id', $schoolId)
            ->where('student_id', $studentId)
            ->orderByDesc('incident_date')
            ->get();

        $actor = $request->attributes->get('auth_actor');
        $this->audit->record('G2', 'student.discipline_viewed', 'stu_discipline_incidents', $studentId, null, ['count' => count($rows)], $actor, $request->ip(), $request->attributes->get('request_id'), $schoolId);

        return response()->json([
            'success' => true,
            'message' => 'Discipline incidents retrieved.',
            'data'    => $rows,
            'meta'    => ['requestId' => $request->attributes->get('request_id')],
            'error'   => null,
        ]);
    }
}
