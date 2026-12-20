<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Sale> */
class SaleFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'customer_name' => fake()->name(),
            'sold_at' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'shipping_cost' => '0.00',
            'discount' => '0.00',
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /** Adds a line after creation, taking stock from the item (a new one with 10 units when omitted); call it once per line. */
    public function withLine(?Item $item = null, int $quantity = 1, string $unitValue = '49.90'): static
    {
        return $this->afterCreating(fn (Sale $sale) => $sale->addLine([
            'item_id' => ($item ?? Item::factory()->create(['quantity' => 10]))->id, 'quantity' => $quantity, 'unit_value' => $unitValue,
        ]));
    }
}
