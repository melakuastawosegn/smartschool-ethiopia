<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Simple role-membership check middleware complementing EnsurePermission.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $requestId = $request->attributes->get('request_id') ?: ($request->header('X-Request-Id') ?: (string) Str::uuid());
        $actor = $request->attributes->get('auth_actor') ?? $request->user();

        if (!$actor) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication required.',
                'data'    => null,
                'meta'    => ['requestId' => $requestId],
                'error'   => ['code' => 'UNAUTHENTICATED', 'details' => new \stdClass()],
            ], 401);
        }

        if (!empty($allowedRoles) && !in_array($actor->role ?? '', $allowedRoles, true)) {
            return response()->json([
                'success' => false,
                'message' => "Forbidden: role '{$actor->role}' cannot access this endpoint.",
                'data'    => null,
                'meta'    => ['requestId' => $requestId],
                'error'   => ['code' => 'FORBIDDEN', 'details' => ['role' => $actor->role]],
            ], 403);
        }

        return $next($request);
    }
}
