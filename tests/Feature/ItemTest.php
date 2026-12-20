<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_items_list(): void
    {
        $user = User::factory()->create();
        $items = Item::factory()->count(3)->create();

        $response = $this->actingAs($user)->get('/admin/items');

        $response->assertSuccessful();
        foreach ($items as $item) {
            $response->assertSee($item->name);
        }
    }

    public function test_item_auto_generates_slug_when_saved(): void
    {
        $item = Item::create([
            'name' => 'Mechanical Keyboard RGB',
            'quantity' => 10,
            'unit_value' => 89.90,
            'is_active' => true,
        ]);

        $this->assertEquals('mechanical-keyboard-rgb', $item->slug);
    }

    public function test_item_relationships_work_correctly(): void
    {
        $item = Item::factory()->create();

        $image = ItemImage::factory()->create([
            'item_id' => $item->id,
            'is_primary' => true,
        ]);

        $purchase = Purchase::factory()->create([
            'item_id' => $item->id,
        ]);

        $this->assertCount(1, $item->images);
        $this->assertEquals($image->id, $item->primaryImage->id);
        $this->assertCount(1, $item->purchases);
        $this->assertEquals($purchase->id, $item->purchases->first()->id);
    }
}
