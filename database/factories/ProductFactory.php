<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'sale_price' => '49.90',
            'packaging_cost' => '0.00',
            'shipping_cost' => '0.00',
            'other_cost' => '0.00',
            'fee_percent' => '0.00',
            'target_margin' => '30.00',
            'is_active' => false,
        ];
    }
}
