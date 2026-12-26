<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_me_and_logout_with_sanctum_token(): void
    {
        $login = $this->postJson('/api/v1/platform/auth/login', [
            'email'       => 'accountant@school.edu.et',
            'password'    => env('SEED_DEMO_PASSWORD', 'ChangeMe123!'),
            'device_name' => 'PHPUnit Client',
        ])->assertOk()
          ->assertJsonPath('success', true)
          ->assertJsonPath('data.user.role', 'accountant');

        $token = $login->json('data.token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/v1/platform/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'accountant@school.edu.et');

        $this->withToken($token)
            ->postJson('/api/v1/platform/auth/logout')
            ->assertOk();

        // After logout the token row is deleted from personal_access_tokens
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_five_failed_logins_lock_account_for_15_minutes(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            $this->postJson('/api/v1/platform/auth/login', [
                'email'    => 'cashier@school.edu.et',
                'password' => 'wrong-password',
            ])->assertUnauthorized();
        }

        // 5th attempt locks the account and returns 429 RATE_LIMITED
        $this->postJson('/api/v1/platform/auth/login', [
            'email'    => 'cashier@school.edu.et',
            'password' => 'wrong-password',
        ])->assertStatus(429)
          ->assertJsonPath('error.code', 'RATE_LIMITED');

        // Even the correct password must be blocked while locked
        $this->postJson('/api/v1/platform/auth/login', [
            'email'    => 'cashier@school.edu.et',
            'password' => env('SEED_DEMO_PASSWORD', 'ChangeMe123!'),
        ])->assertStatus(429);
    }

    public function test_password_reset_issue_consume_and_single_use(): void
    {
        $issue = $this->postJson('/api/v1/platform/auth/forgot-password', [
            'email' => 'teacher@school.edu.et',
        ])->assertOk();

        $resetToken = $issue->json('data.reset_token');
        $this->assertNotEmpty($resetToken);

        $this->postJson('/api/v1/platform/auth/reset-password', [
            'email'                 => 'teacher@school.edu.et',
            'token'                 => $resetToken,
            'password'              => 'NewStrongPass99!',
            'password_confirmation' => 'NewStrongPass99!',
        ])->assertOk();

        // Consuming the same token twice must fail
        $this->postJson('/api/v1/platform/auth/reset-password', [
            'email'                 => 'teacher@school.edu.et',
            'token'                 => $resetToken,
            'password'              => 'AnotherPass99!',
            'password_confirmation' => 'AnotherPass99!',
        ])->assertStatus(422);

        // New password works
        $this->postJson('/api/v1/platform/auth/login', [
            'email'    => 'teacher@school.edu.et',
            'password' => 'NewStrongPass99!',
        ])->assertOk();
    }

    public function test_session_listing_and_revocation_enforces_ownership(): void
    {
        $userA = User::where('email', 'cashier@school.edu.et')->first();
        $userB = User::where('email', 'teacher@school.edu.et')->first();

        $tokenA = $userA->createToken('Laptop A');
        $tokenB = $userB->createToken('Phone B');

        $this->withToken($tokenA->plainTextToken)
            ->getJson('/api/v1/platform/sessions')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Cashier cannot revoke teacher's session
        $this->withToken($tokenA->plainTextToken)
            ->deleteJson("/api/v1/platform/sessions/{$tokenB->accessToken->id}")
            ->assertForbidden();

        // Cashier CAN revoke own session
        $this->withToken($tokenA->plainTextToken)
            ->deleteJson("/api/v1/platform/sessions/{$tokenA->accessToken->id}")
            ->assertOk();
    }

    public function test_optional_mfa_hook_triggers_202_challenge(): void
    {
        User::where('email', 'principal@school.edu.et')->update(['mfa_enabled' => true, 'mfa_method' => 'totp']);

        $this->postJson('/api/v1/platform/auth/login', [
            'email'    => 'principal@school.edu.et',
            'password' => env('SEED_DEMO_PASSWORD', 'ChangeMe123!'),
        ])->assertStatus(202)
          ->assertJsonPath('data.mfa_required', true);
    }
}
