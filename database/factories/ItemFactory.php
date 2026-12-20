<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\StockMovementType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /** Keeps factory items consistent with the ledger: the starting quantity gets its opening movement. */
    public function configure(): static
    {
        return $this->afterCreating(function (Item $item): void {
            if ($item->quantity > 0) {
                $item->movements()->create([
                    'quantity' => $item->quantity,
                    'type' => StockMovementType::Adjustment,
                    'reason' => 'Estoque inicial',
                    'occurred_at' => now(),
                ]);
            }
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
            'description' => fake()->optional()->sentence(),
            'quantity' => fake()->numberBetween(0, 100),
            'unit_value' => fake()->randomFloat(2, 5, 500),
            'is_active' => true,
        ];
    }
}
