<?php

namespace Tests\Unit;

use App\Money;
use App\ProfitSimulation;
use PHPUnit\Framework\TestCase;

class ProfitSimulationTest extends TestCase
{
    public function test_simulation_accounts_for_purchase_cost_shipping_packaging_discount_and_fees(): void
    {
        $result = ProfitSimulation::calculate(1200, 3000, 2, 500, 100, 200, 200, 1000, 3000);

        $this->assertSame([
            'revenue' => 5800,
            'purchase_cost' => 2400,
            'expenses' => 900,
            'fees' => 580,
            'profit' => 1920,
            'margin' => 33.1,
            'break_even_price' => 1934,
            'target_price' => 2850,
        ], $result);
    }

    public function test_simulation_shows_losses_and_does_not_suggest_impossible_margins(): void
    {
        $result = ProfitSimulation::calculate(2000, 1000, feeBasisPoints: 10000, targetMarginBasisPoints: 3000);

        $this->assertSame(-2000, $result['profit']);
        $this->assertNull($result['break_even_price']);
        $this->assertNull($result['target_price']);
    }

    public function test_money_uses_integer_cents_without_float_rounding_in_calculations(): void
    {
        $this->assertSame(30, Money::cents('0.10') * 3);
        $this->assertSame('104.80', Money::decimal(10480));
        $this->assertSame('-0.01', Money::decimal(-1));
    }
}
