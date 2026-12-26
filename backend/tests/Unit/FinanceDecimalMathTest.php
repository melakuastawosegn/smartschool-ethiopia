<?php

namespace Tests\Unit;

use App\Services\Finance\BudgetService;
use App\Services\Finance\PaymentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinanceDecimalMathTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_decimal_string_formats_exact_two_decimals(): void
    {
        $service = app(PaymentService::class);
        $this->assertSame('0.00', $service->decimalString(0));
        $this->assertSame('15800.00', $service->decimalString(15800));
        $this->assertSame('1234.56', $service->decimalString('1234.564'));
        $this->assertSame('1234.57', $service->decimalString('1234.565'));
        $this->assertSame('0.30', $service->decimalString(0.1 + 0.2));
    }

    public function test_budget_thresholds_warn_at_80_and_block_over_100(): void
    {
        $schoolId = (int) DB::table('plt_schools')->value('id');
        $deptId = DB::table('plt_departments')->where('code', 'DEPT-ACA')->value('id');

        // Academics planned=850000, actual=612400 -> 72.05%
        $budgets = app(BudgetService::class);

        // +50,000 -> 662,400 / 850,000 = 77.93% (allowed, no warning)
        $ok = $budgets->evaluate($deptId, '50000.00', '2026/2027', $schoolId);
        $this->assertTrue($ok['allowed']);
        $this->assertFalse($ok['warning']);

        // +67,600 -> 680,000 / 850,000 = 80.00% (allowed WITH warning)
        $warn = $budgets->evaluate($deptId, '67600.00', '2026/2027', $schoolId);
        $this->assertTrue($warn['allowed']);
        $this->assertTrue($warn['warning']);
        $this->assertEquals(80.0, $warn['utilization_pct']);

        // +237,600 -> 850,000 / 850,000 = 100.00% (allowed WITH warning)
        $exact = $budgets->evaluate($deptId, '237600.00', '2026/2027', $schoolId);
        $this->assertTrue($exact['allowed']);
        $this->assertTrue($exact['warning']);

        // +237,600.01 -> >100% (BLOCKED)
        $over = $budgets->evaluate($deptId, '237600.01', '2026/2027', $schoolId);
        $this->assertFalse($over['allowed']);
        $this->assertTrue($over['warning']);
    }

    public function test_sub_birr_partial_payments_keep_zero_drift(): void
    {
        $service = app(PaymentService::class);
        $res1 = $service->collect([
            'invoice_id'     => 1,
            'amount_paid'    => '0.10',
            'payment_method' => 'Cash',
            'reference_no'   => 'DRIFT-01',
        ]);
        $this->assertSame('25799.90', $res1['invoice']->balance_due);

        $res2 = $service->collect([
            'invoice_id'     => 1,
            'amount_paid'    => '0.20',
            'payment_method' => 'Cash',
            'reference_no'   => 'DRIFT-02',
        ]);
        $this->assertSame('0.30', $res2['invoice']->paid_amount);
        $this->assertSame('25799.70', $res2['invoice']->balance_due);
    }
}
