<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Http\Controllers\Controller;
use App\Services\TechOps\CrossSystemAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Group 1 — Shared Reference Data Spine (schools, settings, departments,
 * academic years, terms, holidays, roles & permissions).
 */
class PlatformController extends Controller
{
    public function __construct(private CrossSystemAuditService $audit) {}

    public function schoolProfile(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $school = DB::table('plt_schools')->where('id', $schoolId)->first();
        $settings = DB::table('plt_settings')->where('school_id', $schoolId)->first();
        $activeYear = DB::table('plt_academic_years')->where('school_id', $schoolId)->where('is_active', true)->first();
        $currentTerm = $activeYear
            ? DB::table('plt_terms')->where('academic_year_id', $activeYear->id)->where('is_current', true)->first()
            : null;

        return response()->json([
            'success' => true,
            'message' => 'School profile retrieved.',
            'data'    => [
                'school'        => $school,
                'settings'      => $settings,
                'academic_year' => $activeYear,
                'current_term'  => $currentTerm,
            ],
            'meta'    => ['requestId' => $request->attributes->get('request_id')],
            'error'   => null,
        ]);
    }

    public function academicYears(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $years = DB::table('plt_academic_years')
            ->where('school_id', $schoolId)
            ->orderByDesc('start_date')
            ->get()
            ->map(function ($year) {
                $year->terms = DB::table('plt_terms')->where('academic_year_id', $year->id)->orderBy('start_date')->get();
                return $year;
            });

        return response()->json([
            'success' => true,
            'message' => 'Academic years retrieved.',
            'data'    => $years,
            'meta'    => ['requestId' => $request->attributes->get('request_id')],
            'error'   => null,
        ]);
    }

    public function storeAcademicYear(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $data = $request->validate([
            'name'                 => 'required|string|max:32',
            'ethiopian_year'       => 'nullable|string|max:20',
            'start_date'           => 'required|date',
            'end_date'             => 'required|date|after:start_date',
            'promotion_start_date' => 'nullable|date',
            'promotion_end_date'   => 'nullable|date|after_or_equal:promotion_start_date',
            'is_active'            => 'boolean',
        ]);

        $id = DB::table('plt_academic_years')->insertGetId([
            ...$data,
            'school_id'  => $schoolId,
            'status'     => 'open',
            'is_active'  => (bool) ($data['is_active'] ?? false),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $actor = $request->attributes->get('auth_actor');
        $this->audit->record('G1', 'academic_year.created', 'academic_year', $id, null, $data, $actor, $request->ip(), $request->attributes->get('request_id'), $schoolId);

        return response()->json([
            'success' => true,
            'message' => 'Academic year created.',
            'data'    => DB::table('plt_academic_years')->where('id', $id)->first(),
            'meta'    => ['requestId' => $request->attributes->get('request_id')],
            'error'   => null,
        ], 201);
    }

    public function departments(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $rows = DB::table('plt_departments')->where('school_id', $schoolId)->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'message' => 'Departments retrieved.',
            'data'    => $rows,
            'meta'    => ['requestId' => $request->attributes->get('request_id')],
            'error'   => null,
        ]);
    }

    public function holidays(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $rows = DB::table('plt_holidays')->where('school_id', $schoolId)->orderBy('holiday_date')->get();

        return response()->json([
            'success' => true,
            'message' => 'Holidays retrieved.',
            'data'    => $rows,
            'meta'    => ['requestId' => $request->attributes->get('request_id')],
            'error'   => null,
        ]);
    }

    public function roles(Request $request)
    {
        $schoolId = (int) $request->attributes->get('school_id', 1);
        $roles = DB::table('plt_roles')->where('school_id', $schoolId)->orderBy('key')->get()->map(function ($role) {
            $role->permissions = DB::table('plt_role_permissions')
                ->join('plt_permissions', 'plt_permissions.id', '=', 'plt_role_permissions.permission_id')
                ->where('plt_role_permissions.role_id', $role->id)
                ->pluck('plt_permissions.key')
                ->all();
            return $role;
        });

        return response()->json([
            'success' => true,
            'message' => 'Roles retrieved.',
            'data'    => $roles,
            'meta'    => ['requestId' => $request->attributes->get('request_id')],
            'error'   => null,
        ]);
    }
}
