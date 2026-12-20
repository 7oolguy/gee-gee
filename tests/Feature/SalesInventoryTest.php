<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Purchase;
use App\Models\Sells;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SalesInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_calculates_total_and_updates_stock_on_create_edit_and_delete(): void
    {
        $item = Item::factory()->create(['quantity' => 10]);

        $sale = Sells::factory()->for($item)->create([
            'quantity' => 2, 'unit_value' => '49.90', 'shipping_cost' => '10.00', 'discount' => '5.00',
        ]);

        $this->assertSame('104.80', $sale->total_value);
        $this->assertSame(8, $item->fresh()->quantity);

        $sale->update(['quantity' => 3]);
        $this->assertSame(7, $item->fresh()->quantity);
        $sale->update(['notes' => 'Entrega combinada']);
        $this->assertSame(7, $item->fresh()->quantity);
        $sale->delete();
        $this->assertSame(10, $item->fresh()->quantity);
    }

    public function test_moving_sale_to_another_item_restores_original_stock(): void
    {
        $oldItem = Item::factory()->create(['quantity' => 5]);
        $newItem = Item::factory()->create(['quantity' => 8]);
        $sale = Sells::factory()->for($oldItem)->create(['quantity' => 2]);

        $sale->update(['item_id' => $newItem->id, 'quantity' => 3]);

        $this->assertSame(5, $oldItem->fresh()->quantity);
        $this->assertSame(5, $newItem->fresh()->quantity);
    }

    public function test_overselling_does_not_persist_sale_or_change_stock(): void
    {
        $item = Item::factory()->create(['quantity' => 1]);

        try {
            Sells::factory()->for($item)->create(['quantity' => 2]);
            $this->fail('A venda sem estoque deveria ser recusada.');
        } catch (ValidationException $exception) {
            $this->assertSame(['Quantidade indisponível no estoque.'], $exception->errors()['quantity']);
        }

        $this->assertDatabaseCount('sells', 0);
        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_failed_sale_edit_preserves_previous_sale_and_inventory(): void
    {
        $item = Item::factory()->create(['quantity' => 3]);
        $sale = Sells::factory()->for($item)->create(['quantity' => 2]);

        try {
            $sale->update(['quantity' => 4]);
            $this->fail('O aumento sem estoque deveria ser recusado.');
        } catch (ValidationException) {
            $this->assertSame(2, $sale->fresh()->quantity);
        }

        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_purchase_updates_use_quantity_difference_and_preserve_stock_on_notes_edit(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        $purchase = Purchase::factory()->for($item)->create(['quantity' => 5]);

        $purchase->update(['quantity' => 3]);
        $purchase->update(['notes' => 'Nota fiscal recebida']);

        $this->assertSame(3, $item->fresh()->quantity);
    }

    public function test_purchase_cannot_be_removed_if_it_would_leave_negative_stock(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        $purchase = Purchase::factory()->for($item)->create(['quantity' => 5]);
        Sells::factory()->for($item)->create(['quantity' => 4]);

        try {
            $purchase->delete();
            $this->fail('A compra necessária ao estoque não deveria ser removida.');
        } catch (ValidationException) {
            $this->assertModelExists($purchase);
        }

        $this->assertSame(1, $item->fresh()->quantity);
    }
}
