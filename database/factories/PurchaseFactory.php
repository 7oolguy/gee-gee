<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Purchase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 50);
        $unitValue = fake()->randomFloat(2, 2, 200);
        $shipping = fake()->randomElement([0.00, 15.00, 25.50, 40.00]);
        $discount = min(($quantity * $unitValue) + $shipping, fake()->randomElement([0.00, 5.00, 10.00]));
        $total = max(0, ($quantity * $unitValue) + $shipping - $discount);

        return [
            'item_id' => Item::factory(),
            'supplier' => fake()->company(),
            'cnpj' => fake()->numerify('##.###.###/0001-##'),
            'url' => fake()->optional()->url(),
            'quantity' => $quantity,
            'unit_value' => $unitValue,
            'shipping_cost' => $shipping,
            'discount' => $discount,
            'total_value' => $total,
            'purchased_at' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
