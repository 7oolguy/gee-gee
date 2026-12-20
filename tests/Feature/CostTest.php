<?php

namespace Tests\Feature;

use App\ItemCost;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\Sale;
use App\ProfitReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CostTest extends TestCase
{
    use RefreshDatabase;

    private function buy(Item $item, int $quantity, string $unit, string $date, string $shipping = '0.00', string $discount = '0.00'): Purchase
    {
        return Purchase::place([
            'supplier' => 'Fornecedor', 'purchased_at' => $date, 'shipping_cost' => $shipping, 'discount' => $discount,
            'lines' => [['item_id' => $item->id, 'quantity' => $quantity, 'unit_value' => $unit]],
        ]);
    }

    private function sell(Item $item, int $quantity, string $unit, string $date, string $shipping = '0.00'): Sale
    {
        return Sale::place([
            'sold_at' => $date, 'shipping_cost' => $shipping,
            'lines' => [['item_id' => $item->id, 'quantity' => $quantity, 'unit_value' => $unit]],
        ]);
    }

    /** Re-saves the single line of an order with new values. */
    private function reviseLine(Purchase|Sale $order, array $changes): void
    {
        $line = $order->lines()->first();
        $order->revise(['lines' => [array_merge($line->only(['id', 'item_id', 'quantity', 'unit_value']), $changes)]]);
    }

    private function unitCost(Sale $sale): string
    {
        return $sale->lines()->first()->unit_cost;
    }

    public function test_average_cost_weights_several_purchases_including_shipping_and_discount(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        $this->buy($item, 10, '10.00', '2026-01-01');
        // 10 x 20.00 + 20.00 shipping - 10.00 discount = 210.00 landed
        $this->buy($item, 10, '20.00', '2026-01-02', '20.00', '10.00');

        $this->assertSame('15.50', $item->fresh()->average_cost);

        $sale = $this->sell($item, 5, '40.00', '2026-01-03');

        $this->assertSame('15.50', $this->unitCost($sale));
        $this->assertSame('15.50', $item->fresh()->average_cost);
    }

    public function test_back_dated_purchase_changes_cost_of_later_sales(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        $this->buy($item, 10, '10.00', '2026-01-10');
        $sale = $this->sell($item, 5, '30.00', '2026-01-20');
        $this->assertSame('10.00', $this->unitCost($sale));

        $this->buy($item, 10, '20.00', '2026-01-15');

        $this->assertSame('15.00', $this->unitCost($sale));
        $this->assertSame('15.00', $item->fresh()->average_cost);
    }

    public function test_same_day_purchase_counts_before_sale_regardless_of_id(): void
    {
        $item = Item::factory()->create(['quantity' => 5]);
        $sale = $this->sell($item, 1, '30.00', '2026-02-01');
        $this->assertSame('0.00', $this->unitCost($sale));

        $this->buy($item, 5, '12.00', '2026-02-01');

        $this->assertSame('12.00', $this->unitCost($sale));
    }

    public function test_editing_and_deleting_a_purchase_recalculates_sale_costs(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        $first = $this->buy($item, 10, '10.00', '2026-01-01');
        $second = $this->buy($item, 10, '20.00', '2026-01-02');
        $sale = $this->sell($item, 4, '30.00', '2026-01-03');
        $this->assertSame('15.00', $this->unitCost($sale));

        $this->reviseLine($second, ['unit_value' => '30.00']);
        $this->assertSame('20.00', $this->unitCost($sale));

        $second->delete();
        $this->assertSame('10.00', $this->unitCost($sale));
        $this->assertSame('10.00', $item->fresh()->average_cost);

        $sale->delete();
        $first->delete();
        $this->assertSame('0.00', $item->fresh()->average_cost);
    }

    public function test_editing_and_deleting_a_sale_recalculates_remaining_cost(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        $this->buy($item, 10, '10.00', '2026-01-01');
        $this->buy($item, 10, '20.00', '2026-01-10');
        $early = $this->sell($item, 10, '30.00', '2026-01-05');
        $late = $this->sell($item, 5, '30.00', '2026-01-15');

        $this->assertSame('10.00', $this->unitCost($early));
        $this->assertSame('20.00', $this->unitCost($late));

        $this->reviseLine($early, ['quantity' => 5]);
        $this->assertSame('16.67', $this->unitCost($late));

        $early->delete();
        $this->assertSame('15.00', $this->unitCost($late));
    }

    public function test_rounding_stays_in_whole_cents(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        // 3 units for 10.00 total: 3.333... per unit
        $this->buy($item, 3, '3.33', '2026-01-01', '0.01');
        $sale = $this->sell($item, 3, '5.00', '2026-01-02');

        $this->assertSame('3.33', $this->unitCost($sale));
        $this->assertSame(999, ProfitReport::forSale($sale)['cost']);

        $result = ItemCost::replay(
            [['date' => '2026-01-01', 'id' => 1, 'quantity' => 3, 'total' => 1000]],
            [['date' => '2026-01-02', 'id' => 1, 'quantity' => 1]],
        );
        $this->assertSame(333, $result['sale_costs'][1]);
        $this->assertSame(334, $result['average_cost']); // remaining 2 units hold 667 cents
    }

    public function test_profit_and_margin_per_sale_and_period(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        $this->buy($item, 20, '10.00', '2026-01-01');
        // revenue 2 x 25.00 + 10.00 shipping - 0 = 60.00; cost 20.00
        $inside = $this->sell($item, 2, '25.00', '2026-03-10', '10.00');
        $this->sell($item, 1, '30.00', '2026-03-31');
        $this->sell($item, 1, '99.00', '2026-04-01');

        $this->assertSame(
            ['revenue' => 6000, 'cost' => 2000, 'profit' => 4000, 'margin' => 66.67],
            ProfitReport::forSale($inside),
        );

        $march = ProfitReport::forPeriod(now()->setDate(2026, 3, 1), now()->setDate(2026, 3, 31));
        $this->assertSame(['revenue' => 9000, 'cost' => 3000, 'profit' => 6000, 'margin' => 66.67], $march);
        $this->assertCount(2, ProfitReport::bySale(now()->setDate(2026, 3, 1), now()->setDate(2026, 3, 31)));

        $empty = ProfitReport::forPeriod(now()->setDate(2025, 1, 1), now()->setDate(2025, 1, 31));
        $this->assertSame(['revenue' => 0, 'cost' => 0, 'profit' => 0, 'margin' => 0.0], $empty);
    }

    public function test_landed_cost_of_a_multi_line_purchase_uses_each_line_shipping_share(): void
    {
        [$cheap, $pricey] = Item::factory()->count(2)->create(['quantity' => 0]);
        // subtotals 20.00 and 60.00: 8.00 shipping splits 2.00 / 6.00
        Purchase::place(['supplier' => 'Fornecedor', 'purchased_at' => '2026-01-01', 'shipping_cost' => '8.00', 'lines' => [
            ['item_id' => $cheap->id, 'quantity' => 2, 'unit_value' => '10.00'],
            ['item_id' => $pricey->id, 'quantity' => 2, 'unit_value' => '30.00'],
        ]]);

        $this->assertSame('11.00', $cheap->fresh()->average_cost);
        $this->assertSame('33.00', $pricey->fresh()->average_cost);
    }

    public function test_changing_only_the_purchase_date_recalculates_sale_costs(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        $this->buy($item, 10, '10.00', '2026-01-01');
        $late = $this->buy($item, 10, '20.00', '2026-01-20');
        $sale = $this->sell($item, 5, '30.00', '2026-01-10');
        $this->assertSame('10.00', $this->unitCost($sale));

        $late->revise(['purchased_at' => '2026-01-05']);

        $this->assertSame('15.00', $this->unitCost($sale));
    }
}
