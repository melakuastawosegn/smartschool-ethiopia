<?php

namespace App\Http\Controllers\Api\V1\Platform;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TechOps\CrossSystemAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Group 1 Module 1 (Auth & Access Control) and Module 8 (Sessions & Devices).
 * Uses Laravel Sanctum Bearer tokens with 5-attempt / 15-minute lockout.
 */
class AuthController extends Controller
{
    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;

    public function __construct(private CrossSystemAuditService $audit) {}

    public function login(Request $request)
    {
        $requestId = $request->header('X-Request-Id') ?: (string) Str::uuid();

        $data = $request->validate([
            'email'       => 'required|email',
            'password'    => 'required|string',
            'device_name' => 'nullable|string|max:120',
        ]);

        $user = User::where('email', strtolower(trim($data['email'])))->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
                'data'    => null,
                'meta'    => ['requestId' => $requestId],
                'error'   => ['code' => 'UNAUTHENTICATED', 'details' => new \stdClass()],
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Account is inactive. Contact administrator.',
                'data'    => null,
                'meta'    => ['requestId' => $requestId],
                'error'   => ['code' => 'FORBIDDEN', 'details' => new \stdClass()],
            ], 403);
        }

        if ($user->isLocked()) {
            return response()->json([
                'success' => false,
                'message' => 'Account is temporarily locked due to too many failed login attempts.',
                'data'    => null,
                'meta'    => ['requestId' => $requestId],
                'error'   => [
                    'code'    => 'RATE_LIMITED',
                    'details' => ['locked_until' => $user->locked_until->toIso8601String()],
                ],
            ], 429);
        }

        if (!Hash::check($data['password'], $user->password)) {
            $attempts = (int) $user->failed_attempts + 1;
            $updates = ['failed_attempts' => $attempts];
            $locked = false;

            if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
                $updates['locked_until'] = now()->addMinutes(self::LOCKOUT_MINUTES);
                $locked = true;
            }

            $user->forceFill($updates)->save();

            $this->audit->record(
                'G1',
                $locked ? 'auth.account_locked' : 'auth.login_failed',
                'user',
                $user->id,
                null,
                ['failed_attempts' => $attempts, 'locked' => $locked],
                $user,
                $request->ip(),
                $requestId,
                $user->school_id
            );

            return response()->json([
                'success' => false,
                'message' => $locked
                    ? 'Account locked for 15 minutes after 5 failed attempts.'
                    : 'Invalid email or password.',
                'data'    => null,
                'meta'    => ['requestId' => $requestId],
                'error'   => [
                    'code'    => $locked ? 'RATE_LIMITED' : 'UNAUTHENTICATED',
                    'details' => ['remaining_attempts' => max(0, self::MAX_FAILED_ATTEMPTS - $attempts)],
                ],
            ], $locked ? 429 : 401);
        }

        // Reset lockout counter on valid credentials
        $user->forceFill(['failed_attempts' => 0, 'locked_until' => null])->save();

        // Optional MFA hook — provider intentionally deferred pending stakeholder decision
        if ($user->mfa_enabled) {
            return response()->json([
                'success' => true,
                'message' => 'MFA verification required.',
                'data'    => [
                    'mfa_required' => true,
                    'mfa_method'   => $user->mfa_method ?? 'pending_configuration',
                    'user_id'      => $user->id,
                ],
                'meta'    => ['requestId' => $requestId],
                'error'   => null,
            ], 202);
        }

        $deviceName = $data['device_name'] ?? substr((string) $request->userAgent(), 0, 80) ?: 'Web Browser';
        $newToken = $user->createToken($deviceName);

        DB::table('personal_access_tokens')
            ->where('id', $newToken->accessToken->id)
            ->update([
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
            ]);

        $this->audit->record(
            'G1',
            'auth.login',
            'user',
            $user->id,
            null,
            ['device_name' => $deviceName],
            $user,
            $request->ip(),
            $requestId,
            $user->school_id
        );

        return response()->json([
            'success' => true,
            'message' => 'Signed in successfully.',
            'data'    => [
                'token'      => $newToken->plainTextToken,
                'token_type' => 'Bearer',
                'user'       => [
                    'id'                => $user->id,
                    'school_id'         => $user->school_id,
                    'name'              => $user->name,
                    'email'             => $user->email,
                    'role'              => $user->role,
                    'locale'            => $user->locale ?? 'en',
                    'linked_student_id' => $user->linked_student_id,
                    'permissions'       => $user->permissions(),
                ],
            ],
            'meta'    => ['requestId' => $requestId],
            'error'   => null,
        ]);
    }

    public function me(Request $request)
    {
        $requestId = $request->header('X-Request-Id') ?: (string) Str::uuid();
        $user = $request->user();

        return response()->json([
            'success' => true,
            'message' => 'Authenticated user profile.',
            'data'    => [
                'id'                => $user->id,
                'school_id'         => $user->school_id,
                'name'              => $user->name,
                'email'             => $user->email,
                'role'              => $user->role,
                'phone'             => $user->phone,
                'locale'            => $user->locale ?? 'en',
                'linked_student_id' => $user->linked_student_id,
                'mfa_enabled'       => (bool) $user->mfa_enabled,
                'permissions'       => $user->permissions(),
            ],
            'meta'    => ['requestId' => $requestId],
            'error'   => null,
        ]);
    }

    public function logout(Request $request)
    {
        $requestId = $request->header('X-Request-Id') ?: (string) Str::uuid();
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($token) {
            $token->delete();
        }

        $this->audit->record('G1', 'auth.logout', 'user', $user?->id, null, null, $user, $request->ip(), $requestId, $user?->school_id);

        return response()->json([
            'success' => true,
            'message' => 'Signed out successfully.',
            'data'    => null,
            'meta'    => ['requestId' => $requestId],
            'error'   => null,
        ]);
    }

    public function forgotPassword(Request $request)
    {
        $requestId = $request->header('X-Request-Id') ?: (string) Str::uuid();
        $data = $request->validate(['email' => 'required|email']);
        $email = strtolower(trim($data['email']));

        $plainToken = null;
        $user = User::where('email', $email)->first();

        if ($user) {
            $plainToken = Str::random(48);
            DB::table('plt_password_resets')->insert([
                'email'      => $email,
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => now()->addHour(),
                'used_at'    => null,
                'created_at' => now(),
            ]);

            $this->audit->record('G1', 'auth.password_reset_issued', 'user', $user->id, null, ['email' => $email], $user, $request->ip(), $requestId, $user->school_id);
        }

        // Only expose raw reset token in local/testing environments (no mail gateway in dev)
        $responseData = app()->environment(['local', 'testing']) && $plainToken
            ? ['reset_token' => $plainToken]
            : new \stdClass();

        return response()->json([
            'success' => true,
            'message' => 'If that email exists, a password reset link has been issued.',
            'data'    => $responseData,
            'meta'    => ['requestId' => $requestId],
            'error'   => null,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $requestId = $request->header('X-Request-Id') ?: (string) Str::uuid();
        $data = $request->validate([
            'email'    => 'required|email',
            'token'    => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $email = strtolower(trim($data['email']));
        $hash = hash('sha256', $data['token']);

        $record = DB::table('plt_password_resets')
            ->where('email', $email)
            ->where('token_hash', $hash)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired password reset token.',
                'data'    => null,
                'meta'    => ['requestId' => $requestId],
                'error'   => ['code' => 'VALIDATION_ERROR', 'details' => new \stdClass()],
            ], 422);
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Account not found.',
                'data'    => null,
                'meta'    => ['requestId' => $requestId],
                'error'   => ['code' => 'NOT_FOUND', 'details' => new \stdClass()],
            ], 404);
        }

        DB::transaction(function () use ($user, $data, $record, $request, $requestId) {
            $user->forceFill([
                'password'        => Hash::make($data['password']),
                'failed_attempts' => 0,
                'locked_until'    => null,
            ])->save();

            DB::table('plt_password_resets')->where('id', $record->id)->update(['used_at' => now()]);
            // Revoke all existing sessions after password change
            $user->tokens()->delete();

            $this->audit->record('G1', 'auth.password_reset_completed', 'user', $user->id, null, ['sessions_revoked' => true], $user, $request->ip(), $requestId, $user->school_id);
        });

        return response()->json([
            'success' => true,
            'message' => 'Password reset successfully. Please sign in again.',
            'data'    => null,
            'meta'    => ['requestId' => $requestId],
            'error'   => null,
        ]);
    }

    public function sessions(Request $request)
    {
        $requestId = $request->header('X-Request-Id') ?: (string) Str::uuid();
        $user = $request->user();
        $currentId = $user->currentAccessToken()?->id;

        $sessions = DB::table('personal_access_tokens')
            ->where('tokenable_type', User::class)
            ->where('tokenable_id', $user->id)
            ->select('id', 'name', 'ip_address', 'user_agent', 'last_used_at', 'expires_at', 'created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function ($s) use ($currentId) {
                $s->is_current = ((int) $s->id === (int) $currentId);
                return $s;
            });

        return response()->json([
            'success' => true,
            'message' => 'Active device sessions retrieved.',
            'data'    => $sessions,
            'meta'    => ['requestId' => $requestId],
            'error'   => null,
        ]);
    }

    public function revokeSession(Request $request, int $id)
    {
        $requestId = $request->header('X-Request-Id') ?: (string) Str::uuid();
        $user = $request->user();

        $token = DB::table('personal_access_tokens')->where('id', $id)->first();
        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Session not found.',
                'data'    => null,
                'meta'    => ['requestId' => $requestId],
                'error'   => ['code' => 'NOT_FOUND', 'details' => new \stdClass()],
            ], 404);
        }

        $isOwner = ((int) $token->tokenable_id === (int) $user->id && $token->tokenable_type === User::class);
        if (!$isOwner && !$user->hasPermission('sessions:revoke')) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden: cannot revoke another user session.',
                'data'    => null,
                'meta'    => ['requestId' => $requestId],
                'error'   => ['code' => 'FORBIDDEN', 'details' => new \stdClass()],
            ], 403);
        }

        DB::table('personal_access_tokens')->where('id', $id)->delete();

        $this->audit->record('G1', 'auth.session_revoked', 'session', $id, null, ['owner_user_id' => $token->tokenable_id], $user, $request->ip(), $requestId, $user->school_id);

        return response()->json([
            'success' => true,
            'message' => 'Session revoked.',
            'data'    => null,
            'meta'    => ['requestId' => $requestId],
            'error'   => null,
        ]);
    }
}
