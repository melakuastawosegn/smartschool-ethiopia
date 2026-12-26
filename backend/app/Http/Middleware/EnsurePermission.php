<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * General RBAC permission middleware for ALL eight groups (replaces EnsureFinanceRole).
 * Supports Laravel Sanctum Bearer tokens and resolves effective permissions from
 * plt_roles -> plt_role_permissions -> plt_permissions.
 *
 * Usage: Route::middleware('permission:finance:read')
 *        Route::middleware('permission:finance:collect,finance:invoice') // any-of
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$requiredPermissions): Response
    {
        $requestId = $request->header('X-Request-Id') ?: (string) Str::uuid();
        $request->attributes->set('request_id', $requestId);

        $user = $request->user();

        // Explicit local/testing convenience ONLY (disabled by default in production)
        if (!$user && app()->environment(['local', 'testing']) && filter_var(env('ALLOW_DEMO_ROLE_HEADER', env('FINANCE_ALLOW_DEMO_HEADER', false)), FILTER_VALIDATE_BOOL)) {
            $demoRole = $request->header('X-Demo-Role');
            if ($demoRole) {
                $schoolId = (int) ($request->header('X-School-Id') ?: (DB::table('plt_schools')->value('id') ?? 1));
                $user = (object) [
                    'id'                => null,
                    'school_id'         => $schoolId,
                    'name'              => 'Demo ' . ucfirst(str_replace('_', ' ', $demoRole)),
                    'role'              => $demoRole,
                    'linked_student_id' => in_array($demoRole, ['parent', 'student'], true) ? 1 : null,
                ];
            }
        }

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication required.',
                'data'    => null,
                'meta'    => ['requestId' => $requestId],
                'error'   => ['code' => 'UNAUTHENTICATED', 'details' => new \stdClass()],
            ], 401);
        }

        $schoolId = (int) ($user->school_id ?? $request->header('X-School-Id') ?: (DB::table('plt_schools')->value('id') ?? 1));
        $permissions = $this->resolvePermissions($user->role ?? '', $schoolId);

        $user->permissions = $permissions;
        $user->school_id = $schoolId;

        $request->attributes->set('auth_actor', $user);
        $request->attributes->set('finance_actor', $user); // backwards compat for G5 services
        $request->attributes->set('school_id', $schoolId);

        if (!empty($requiredPermissions)) {
            $granted = false;
            foreach ($requiredPermissions as $perm) {
                if (in_array($perm, $permissions, true)) {
                    $granted = true;
                    break;
                }
            }

            if (!$granted) {
                return response()->json([
                    'success' => false,
                    'message' => "Forbidden: role '{$user->role}' lacks required permission.",
                    'data'    => null,
                    'meta'    => ['requestId' => $requestId],
                    'error'   => [
                        'code'    => 'FORBIDDEN',
                        'details' => ['required' => $requiredPermissions, 'role' => $user->role],
                    ],
                ], 403);
            }
        }

        return $next($request);
    }

    /**
     * @return array<int, string>
     */
    private function resolvePermissions(string $roleKey, int $schoolId): array
    {
        if ($roleKey === '') {
            return [];
        }

        return DB::table('plt_roles')
            ->join('plt_role_permissions', 'plt_roles.id', '=', 'plt_role_permissions.role_id')
            ->join('plt_permissions', 'plt_permissions.id', '=', 'plt_role_permissions.permission_id')
            ->where('plt_roles.key', $roleKey)
            ->where('plt_roles.school_id', $schoolId)
            ->pluck('plt_permissions.key')
            ->unique()
            ->values()
            ->all();
    }
}
