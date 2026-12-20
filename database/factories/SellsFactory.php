<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Sells;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Sells> */
class SellsFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'item_id' => Item::factory()->state(['quantity' => 10]),
            'quantity' => 1,
            'unit_value' => '49.90',
            'shipping_cost' => '0.00',
            'discount' => '0.00',
            'sold_at' => fake()->date(),
            'customer_name' => fake()->name(),
        ];
    }
}
