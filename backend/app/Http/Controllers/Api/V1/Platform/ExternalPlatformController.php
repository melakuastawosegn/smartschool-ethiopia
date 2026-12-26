<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Isolated read-only External APIs exposed by Group 1 to Groups 2–8.
 */
class ExternalPlatformController extends Controller
{
    public function schoolProfile(Request $request)
    {
        $schoolId = (int) ($request->header('X-School-Id') ?: (DB::table('plt_schools')->value('id') ?? 1));
        $school = DB::table('plt_schools')->where('id', $schoolId)->first();

        return response()->json([
            'success' => true,
            'message' => 'School profile retrieved.',
            'data'    => $school,
            'meta'    => ['requestId' => $request->header('X-Request-Id')],
            'error'   => null,
        ]);
    }

    public function currentAcademicYear(Request $request)
    {
        $schoolId = (int) ($request->header('X-School-Id') ?: (DB::table('plt_schools')->value('id') ?? 1));
        $year = DB::table('plt_academic_years')
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->first();
        $term = $year
            ? DB::table('plt_terms')->where('academic_year_id', $year->id)->where('is_current', true)->first()
            : null;

        return response()->json([
            'success' => true,
            'message' => 'Active academic year retrieved.',
            'data'    => [
                'school_id'        => $schoolId,
                'academic_year_id' => $year?->id,
                'academic_year'    => $year,
                'term_id'          => $term?->id,
                'current_term'     => $term,
            ],
            'meta'    => ['requestId' => $request->header('X-Request-Id')],
            'error'   => null,
        ]);
    }

    public function userSummary(Request $request, int $id)
    {
        $user = DB::table('users')
            ->where('id', $id)
            ->select('id', 'school_id', 'name', 'role', 'status')
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.',
                'data'    => null,
                'meta'    => ['requestId' => $request->header('X-Request-Id')],
                'error'   => ['code' => 'NOT_FOUND', 'details' => new \stdClass()],
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'User summary retrieved.',
            'data'    => $user,
            'meta'    => ['requestId' => $request->header('X-Request-Id')],
            'error'   => null,
        ]);
    }

    public function departments(Request $request)
    {
        $schoolId = (int) ($request->header('X-School-Id') ?: (DB::table('plt_schools')->value('id') ?? 1));
        $rows = DB::table('plt_departments')
            ->where('school_id', $schoolId)
            ->select('id', 'school_id', 'code', 'name')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Departments retrieved.',
            'data'    => $rows,
            'meta'    => ['requestId' => $request->header('X-Request-Id')],
            'error'   => null,
        ]);
    }
}
