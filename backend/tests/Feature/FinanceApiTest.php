<?php

namespace Tests\Feature;

use App\Events\Finance\InvoiceIssued;
use App\Events\Finance\PaymentReceived;
use App\Events\Hr\PayrollPosted;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class FinanceApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_school_auditor_is_read_only(): void
    {
        $this->withHeader('X-Demo-Role', 'school_auditor')
            ->getJson('/api/v1/finance/invoices')
            ->assertOk();

        $this->withHeader('X-Demo-Role', 'school_auditor')
            ->postJson('/api/v1/finance/payments', [
                'invoice_id'     => 1,
                'amount_paid'    => 5000,
                'payment_method' => 'Cash',
                'reference_no'   => 'AUD-BLOCK-01',
            ])
            ->assertForbidden();
    }

    public function test_partial_payment_updates_balance_and_rejects_duplicate_reference(): void
    {
        $payload = [
            'invoice_id'     => 1,
            'amount_paid'    => 10000,
            'payment_method' => 'Telebirr',
            'reference_no'   => 'TLB-TEST-0001',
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

        // Mirrored to cross-system G8 audit trail
        $this->assertDatabaseHas('tch_audit_logs', [
            'group_code' => 'G5',
            'action'     => 'payment.recorded',
        ]);
    }

    public function test_budget_hard_limit_blocks_expense_approval_over_100_percent(): void
    {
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
            'invoice_id'     => 1,
            'amount_paid'    => 5800,
            'payment_method' => 'Chapa',
            'reference_no'   => 'CHP-HOOK-001',
        ]);

        $this->call('POST', '/api/v1/finance/gateway/webhook', [], [], [], [
            'CONTENT_TYPE'     => 'application/json',
            'HTTP_X_SIGNATURE' => 'bad-signature',
        ], $body)->assertUnauthorized();

        $validSig = hash_hmac('sha256', $body, env('FINANCE_WEBHOOK_SECRET', 'dev-local-webhook-secret'));
        $this->call('POST', '/api/v1/finance/gateway/webhook', [], [], [], [
            'CONTENT_TYPE'     => 'application/json',
            'HTTP_X_SIGNATURE' => $validSig,
        ], $body)->assertOk();

        $this->assertEquals('20000.00', number_format((float) DB::table('fin_invoices')->where('id', 1)->value('balance_due'), 2, '.', ''));
    }

    public function test_domain_events_are_dispatched_on_invoice_issue_and_payment(): void
    {
        Event::fake([InvoiceIssued::class, PaymentReceived::class]);

        $this->withHeader('X-Demo-Role', 'accountant')
            ->postJson('/api/v1/finance/invoices/batch-generate', [
                'fee_structure_id' => 1,
                'term'             => 'Term 2',
                'due_date'         => '2027-03-01',
            ])
            ->assertCreated();

        Event::assertDispatched(InvoiceIssued::class);

        $this->withHeader('X-Demo-Role', 'cashier')
            ->postJson('/api/v1/finance/payments', [
                'invoice_id'     => 1,
                'amount_paid'    => 1000,
                'payment_method' => 'Cash',
                'reference_no'   => 'EVT-PAY-001',
            ])
            ->assertCreated();

        Event::assertDispatched(PaymentReceived::class, fn ($e) => $e->amountPaid === '1000.00' && $e->invoiceNo === 'INV-2026-00411');
    }

    public function test_payroll_posted_listener_creates_idempotent_expense(): void
    {
        $schoolId = (int) DB::table('plt_schools')->value('id');
        $deptId = (int) DB::table('plt_departments')->where('code', 'DEPT-ADM')->value('id');

        $event = new PayrollPosted(
            schoolId: $schoolId,
            runNo: 'PAY-2026-12',
            periodStart: '2026-12-01',
            periodEnd: '2026-12-31',
            totalNet: '145000.50',
            departmentTotals: [['department_id' => $deptId, 'amount' => '145000.50']]
        );

        event($event);
        // Replay same run_no — MUST NOT duplicate fin_expenses row
        event($event);

        $this->assertSame(
            1,
            DB::table('fin_expenses')->where('source', 'payroll')->where('source_ref_id', 'PAY-2026-12')->count()
        );
        $this->assertEquals(
            '145000.50',
            number_format((float) DB::table('fin_expenses')->where('source_ref_id', 'PAY-2026-12')->value('amount'), 2, '.', '')
        );
    }

    public function test_complete_g5_lifecycle_endpoints_and_report_permissions(): void
    {
        // Cashier lacks finance:report -> 403
        $this->withHeader('X-Demo-Role', 'cashier')
            ->getJson('/api/v1/finance/reports/summary')
            ->assertForbidden();

        // Accountant / Auditor hold finance:report -> 200
        $this->withHeader('X-Demo-Role', 'school_auditor')
            ->getJson('/api/v1/finance/reports/summary')
            ->assertOk()
            ->assertJsonPath('data.currency', 'ETB');

        // Daily closing detects exact discrepancy
        $this->withHeader('X-Demo-Role', 'cashier')
            ->postJson('/api/v1/finance/reconciliations/close-day', [
                'reconcile_date'     => '2026-12-26',
                'counted_cash_total' => 0,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'reconciled');

        // Payment plan splits exact DECIMAL(12,2) installments
        $this->withHeader('X-Demo-Role', 'accountant')
            ->postJson('/api/v1/finance/payment-plans', [
                'invoice_id' => 1,
                'months'     => 3,
            ])
            ->assertCreated()
            ->assertJsonCount(3, 'data.installments');

        // Scholarship request & Director approval
        $schId = $this->withHeader('X-Demo-Role', 'accountant')
            ->postJson('/api/v1/finance/scholarships', [
                'student_id'    => 1,
                'type'          => 'Merit Scholarship',
                'discount_type' => 'percent',
                'value'         => 10,
                'reason'        => 'Top 5% academic standing',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->withHeader('X-Demo-Role', 'finance_director')
            ->postJson("/api/v1/finance/scholarships/{$schId}/decide", ['status' => 'approved'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        // Adjustment request & approval updates balance without deleting invoice
        $adjId = $this->withHeader('X-Demo-Role', 'accountant')
            ->postJson('/api/v1/finance/adjustments', [
                'invoice_id' => 1,
                'type'       => 'credit_memo',
                'amount'     => 800,
                'reason'     => 'Lab fee adjustment',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->withHeader('X-Demo-Role', 'finance_director')
            ->postJson("/api/v1/finance/adjustments/{$adjId}/decide", ['status' => 'approved'])
            ->assertOk();

        $this->assertEquals('25000.00', number_format((float) DB::table('fin_invoices')->where('id', 1)->value('balance_due'), 2, '.', ''));

        // Non-destructive void on unpaid invoice
        $this->withHeader('X-Demo-Role', 'accountant')
            ->postJson('/api/v1/finance/invoices/1/void', ['reason' => 'Duplicate draft'])
            ->assertOk()
            ->assertJsonPath('data.status', 'voided');

        // Budget revision & expense rejection
        $this->withHeader('X-Demo-Role', 'finance_director')
            ->putJson('/api/v1/finance/budgets/3', ['planned_amount' => 400000])
            ->assertOk()
            ->assertJsonPath('data.planned_amount', '400000.00');

        $this->withHeader('X-Demo-Role', 'finance_director')
            ->postJson('/api/v1/finance/expenses/2/reject')
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        // School Auditor strictly read-only on new write endpoints too
        $this->withHeader('X-Demo-Role', 'school_auditor')
            ->postJson('/api/v1/finance/reconciliations/close-day', [
                'reconcile_date'     => '2026-12-26',
                'counted_cash_total' => 0,
            ])
            ->assertForbidden();
    }

    public function test_all_seven_external_finance_routes_respond_and_local_audit_is_preserved(): void
    {
        // Create one payment so receipt lookup also returns 200
        $payRes = $this->withHeader('X-Demo-Role', 'cashier')
            ->postJson('/api/v1/finance/payments', [
                'invoice_id'     => 1,
                'amount_paid'    => 2000,
                'payment_method' => 'Cash',
                'reference_no'   => 'EXT-TEST-001',
            ])
            ->assertCreated();

        $receiptNo = $payRes->json('data.receipt.receipt_no');
        $this->assertNotEmpty($receiptNo);

        // 1. G1 dashboard summary
        $this->getJson('/api/v1/finance/external/dashboard-summary')
            ->assertOk()
            ->assertJsonPath('data.currency', 'ETB');

        // 2. G2/G3 student clearance
        $this->getJson('/api/v1/finance/external/students/1/clearance')
            ->assertOk()
            ->assertJsonPath('data.total_outstanding_balance', '23800.00');

        // 3. G6 student statement (authorized linked parent)
        $this->withHeader('X-Demo-Role', 'parent')
            ->getJson('/api/v1/finance/external/students/1/statement')
            ->assertOk()
            ->assertJsonPath('data.currency', 'ETB');

        // 4. G6 receipt verification
        $this->getJson("/api/v1/finance/external/receipts/{$receiptNo}")
            ->assertOk()
            ->assertJsonPath('data.receipt_no', $receiptNo);

        // 5. G4 payroll expense confirmation
        $this->getJson('/api/v1/finance/external/payroll-expenses/PAY-NONE')
            ->assertOk()
            ->assertJsonPath('data.posted', false);

        // 6. G7 PO/fine item status
        $this->getJson('/api/v1/finance/external/items/PO-NONE/status')
            ->assertOk()
            ->assertJsonPath('data.status', 'not_received');

        // 7. G8 aggregate reports summary
        $this->getJson('/api/v1/finance/external/reports/summary')
            ->assertOk()
            ->assertJsonPath('data.currency', 'ETB');

        // Verify local fin_audit_logs and G8 tch_audit_logs both recorded payment without mutation
        $finLog = DB::table('fin_audit_logs')->where('action', 'payment.recorded')->first();
        $tchLog = DB::table('tch_audit_logs')->where('group_code', 'G5')->where('action', 'payment.recorded')->first();
        $this->assertNotNull($finLog);
        $this->assertNotNull($tchLog);
        $this->assertSame($finLog->entity_id, $tchLog->entity_id);
    }
}
