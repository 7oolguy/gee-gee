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
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'supplier' => fake()->company(),
            'cnpj' => fake()->numerify('##.###.###/0001-##'),
            'url' => fake()->optional()->url(),
            'shipping_cost' => '0.00',
            'discount' => '0.00',
            'purchased_at' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /** Adds a line after creation (stock and shares are handled by the model); call it once per line. */
    public function withLine(?Item $item = null, int $quantity = 1, string $unitValue = '10.00'): static
    {
        return $this->afterCreating(fn (Purchase $purchase) => $purchase->addLine([
            'item_id' => ($item ?? Item::factory()->create())->id, 'quantity' => $quantity, 'unit_value' => $unitValue,
        ]));
    }
}
