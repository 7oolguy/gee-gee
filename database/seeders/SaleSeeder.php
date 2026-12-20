<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Sale;
use App\Money;
use Illuminate\Database\Seeder;

class SaleSeeder extends Seeder
{
    /** Sales of one or two units from items that are in stock. */
    public function run(): void
    {
        $items = Item::query()->where('quantity', '>=', 2)->get();

        if ($items->isEmpty()) {
            return;
        }

        Sale::factory()->count(5)->create()->each(function (Sale $sale) use ($items): void {
            $item = $items->random()->fresh();
            // Price 60% above the weighted average cost so seeded sales show a realistic profit.
            $price = Money::cents($item->average_cost) > 0 ? intdiv(Money::cents($item->average_cost) * 160 + 50, 100) : fake()->numberBetween(2000, 30000);
            $sale->addLine(['item_id' => $item->id, 'quantity' => 1, 'unit_value' => Money::decimal($price)]);
        });
    }
}
