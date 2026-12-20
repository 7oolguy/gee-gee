<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_purchases_list(): void
    {
        $user = User::factory()->create();
        $purchases = Purchase::factory()->count(2)->create();

        $response = $this->actingAs($user)->get('/admin/purchases');

        $response->assertSuccessful();
        foreach ($purchases as $purchase) {
            $response->assertSee($purchase->supplier);
        }
    }

    public function test_purchase_calculates_total_value_correctly(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);

        $purchase = Purchase::create([
            'item_id' => $item->id,
            'supplier' => 'Tech Distributor Inc',
            'quantity' => 5,
            'unit_value' => 20.00,
            'shipping_cost' => 15.00,
            'discount' => 5.00,
            'purchased_at' => now()->toDateString(),
        ]);

        // (5 * 20.00) + 15.00 - 5.00 = 110.00
        $this->assertEquals(110.00, $purchase->total_value);
    }

    public function test_purchase_automatically_refills_item_inventory(): void
    {
        $item = Item::factory()->create(['quantity' => 10]);

        $purchase = Purchase::create([
            'item_id' => $item->id,
            'supplier' => 'Supplier Co',
            'quantity' => 15,
            'unit_value' => 10.00,
            'shipping_cost' => 0.00,
            'discount' => 0.00,
            'purchased_at' => now()->toDateString(),
        ]);

        $item->refresh();
        $this->assertEquals(25, $item->quantity);

        // Deleting the purchase reduces the stock back
        $purchase->delete();
        $item->refresh();
        $this->assertEquals(10, $item->quantity);
    }
}
