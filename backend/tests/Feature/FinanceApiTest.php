<?php

namespace Tests\Feature;

use Database\Seeders\FinanceDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinanceApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FinanceDemoSeeder::class);
    }

    public function test_school_auditor_is_read_only(): void
    {
        // Auditor can read invoices
        $this->withHeader('X-Demo-Role', 'school_auditor')
            ->getJson('/api/v1/finance/invoices')
            ->assertOk();

        // Auditor CANNOT record payments or create expenses
        $this->withHeader('X-Demo-Role', 'school_auditor')
            ->postJson('/api/v1/finance/payments', [
                'invoice_id' => 1,
                'amount_paid' => 5000,
                'payment_method' => 'Cash',
                'reference_no' => 'AUD-BLOCK-01',
            ])
            ->assertForbidden();
    }

    public function test_partial_payment_updates_balance_and_rejects_duplicate_reference(): void
    {
        $payload = [
            'invoice_id' => 1,
            'amount_paid' => 10000,
            'payment_method' => 'Telebirr',
            'reference_no' => 'TLB-TEST-0001',
        ];

        $this->withHeader('X-Demo-Role', 'cashier')
            ->postJson('/api/v1/finance/payments', $payload)
            ->assertCreated()
            ->assertJsonPath('data.invoice.status', 'partially_paid')
            ->assertJsonPath('data.invoice.balance_due', '15800.00');

        // Duplicate reference must fail with 409 Conflict
        $this->withHeader('X-Demo-Role', 'cashier')
            ->postJson('/api/v1/finance/payments', $payload)
            ->assertStatus(409);
    }

    public function test_budget_hard_limit_blocks_expense_approval_over_100_percent(): void
    {
        // Expense #2 belongs to Maintenance department (already at 320,000 / 320,000 = 100%)
        $this->withHeader('X-Demo-Role', 'finance_director')
            ->postJson('/api/v1/finance/expenses/2/approve')
            ->assertStatus(422);
    }

    public function test_external_clearance_api_returns_expected_status(): void
    {
        $this->getJson('/api/v1/finance/external/students/1/clearance')
            ->assertOk()
            ->assertJsonPath('data.is_cleared', false)
            ->assertJsonPath('data.total_outstanding_balance', '25800.00');
    }

    public function test_signed_webhook_accepts_valid_hmac_and_rejects_invalid(): void
    {
        $body = json_encode([
            'invoice_id' => 1,
            'amount_paid' => 5800,
            'payment_method' => 'Chapa',
            'reference_no' => 'CHP-HOOK-001',
        ]);

        // Invalid signature rejected
        $this->call('POST', '/api/v1/finance/gateway/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE' => 'bad-signature',
        ], $body)->assertUnauthorized();

        // Valid HMAC signature accepted
        $validSig = hash_hmac('sha256', $body, env('FINANCE_WEBHOOK_SECRET', 'dev-local-webhook-secret'));
        $this->call('POST', '/api/v1/finance/gateway/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE' => $validSig,
        ], $body)->assertOk();

        $this->assertEquals('20000.00', DB::table('invoices')->where('id', 1)->value('balance_due'));
    }
}
