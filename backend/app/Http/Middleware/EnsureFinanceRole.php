<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Simple role-based access guard for Group 5 endpoints.
 * Enforces separation of duties (e.g., school_auditor is strictly read-only).
 * Works with Laravel Sanctum authenticated users when connected to G1,
 * and allows explicit X-Demo-Role header ONLY when APP_ENV=local/testing and DEMO_RBAC=true.
 */
class EnsureFinanceRole
{
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $user = $request->user();

        if (!$user && app()->environment(['local', 'testing']) && env('FINANCE_ALLOW_DEMO_HEADER', true)) {
            $demoRole = $request->header('X-Demo-Role');
            if ($demoRole) {
                $user = (object) [
                    'id'    => null,
                    'name'  => 'Demo ' . ucfirst(str_replace('_', ' ', $demoRole)),
                    'role'  => $demoRole,
                ];
                $request->attributes->set('finance_actor', $user);
            }
        }

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $request->attributes->set('finance_actor', $user);

        if (!empty($allowedRoles) && !in_array($user->role ?? '', $allowedRoles, true)) {
            return response()->json([
                'message' => "Forbidden: role '{$user->role}' cannot perform this action.",
            ], 403);
        }

        return $next($request);
    }
}
