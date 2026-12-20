<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Purchase;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Item::factory()
            ->count(10)
            ->has(ItemImage::factory()->count(2), 'images')
            ->has(Purchase::factory()->count(3), 'purchases')
            ->create();
    }
}
