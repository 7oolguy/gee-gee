<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\ItemImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemImage>
 */
class ItemImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'name' => fake()->word().'.jpg',
            'path' => 'items/'.fake()->uuid().'.jpg',
            'size' => fake()->numberBetween(10240, 2048000),
            'ext' => 'jpg',
            'mime_type' => 'image/jpeg',
            'alt_text' => fake()->sentence(3),
            'is_primary' => false,
            'sort_order' => 0,
        ];
    }
}
