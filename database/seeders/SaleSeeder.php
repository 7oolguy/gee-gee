<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Sale;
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
            $sale->addLine(['item_id' => $items->random()->id, 'quantity' => 1, 'unit_value' => (string) fake()->randomFloat(2, 20, 300)]);
        });
    }
}
