<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Purchase;
use Illuminate\Database\Seeder;

class PurchaseSeeder extends Seeder
{
    /** Ten purchases with two to three lines each, restocking existing items. */
    public function run(): void
    {
        $items = Item::query()->get();

        Purchase::factory()->count(10)->create(['shipping_cost' => '15.00'])->each(function (Purchase $purchase) use ($items): void {
            foreach ($items->random(min(3, $items->count())) as $item) {
                $purchase->addLine(['item_id' => $item->id, 'quantity' => fake()->numberBetween(1, 20), 'unit_value' => (string) fake()->randomFloat(2, 2, 200)]);
            }
        });
    }
}
