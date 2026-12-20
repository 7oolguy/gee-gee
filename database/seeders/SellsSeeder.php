<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Sells;
use App\Money;
use Illuminate\Database\Seeder;

class SellsSeeder extends Seeder
{
    /**
     * Sells one to three units of each stocked item at 60% above its average cost, so reports show positive margins.
     */
    public function run(): void
    {
        Item::where('quantity', '>', 0)->where('average_cost', '>', 0)->each(function (Item $item): void {
            Sells::factory()->for($item)->create([
                'quantity' => min(fake()->numberBetween(1, 3), $item->quantity),
                'unit_value' => Money::decimal(intdiv(Money::cents($item->average_cost) * 16, 10)),
                'sold_at' => now()->toDateString(),
            ]);
        });
    }
}
