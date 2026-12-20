<?php

namespace Tests\Feature;

use App\Filament\Resources\Sales\Pages\CreateSale;
use App\Models\Item;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class SalesInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_allocates_shipping_and_discount_and_moves_stock_on_create_edit_and_delete(): void
    {
        [$a, $b] = Item::factory()->count(2)->create(['quantity' => 10]);

        $sale = Sale::place([
            'sold_at' => '2026-10-22', 'shipping_cost' => '10.00', 'discount' => '5.00',
            'lines' => [
                ['item_id' => $a->id, 'quantity' => 2, 'unit_value' => '49.90'],
                ['item_id' => $b->id, 'quantity' => 1, 'unit_value' => '50.20'],
            ],
        ]);

        $this->assertSame('155.00', $sale->total_value);
        $this->assertSame([8, 9], [$a->fresh()->quantity, $b->fresh()->quantity]);
        $lines = $sale->lines()->get();
        $this->assertSame(1000, (int) round($lines->sum('shipping_share') * 100));
        $this->assertSame(500, (int) round($lines->sum('discount_share') * 100));

        $sale->revise(['lines' => [['id' => $lines[0]->id, 'item_id' => $a->id, 'quantity' => 3, 'unit_value' => '49.90']]]);
        $this->assertSame([7, 10], [$a->fresh()->quantity, $b->fresh()->quantity]);

        $sale->revise(['notes' => 'Entrega combinada']);
        $this->assertSame(7, $a->fresh()->quantity);

        $sale->delete();
        $this->assertSame([10, 10], [$a->fresh()->quantity, $b->fresh()->quantity]);
        $this->assertDatabaseCount('sale_items', 0);
    }

    public function test_moving_a_sale_line_to_another_item_restores_original_stock(): void
    {
        $oldItem = Item::factory()->create(['quantity' => 5]);
        $newItem = Item::factory()->create(['quantity' => 8]);
        $sale = Sale::factory()->withLine($oldItem, 2)->create();

        $sale->revise(['lines' => [['id' => $sale->lines()->first()->id, 'item_id' => $newItem->id, 'quantity' => 3, 'unit_value' => '49.90']]]);

        $this->assertSame(5, $oldItem->fresh()->quantity);
        $this->assertSame(5, $newItem->fresh()->quantity);
    }

    public function test_overselling_one_line_does_not_persist_sale_or_change_any_stock(): void
    {
        $ok = Item::factory()->create(['quantity' => 5]);
        $short = Item::factory()->create(['quantity' => 1]);

        try {
            Sale::place(['sold_at' => '2026-10-22', 'lines' => [
                ['item_id' => $ok->id, 'quantity' => 2, 'unit_value' => '10.00'],
                ['item_id' => $short->id, 'quantity' => 2, 'unit_value' => '10.00'],
            ]]);
            $this->fail('A venda sem estoque deveria ser recusada.');
        } catch (ValidationException $exception) {
            $this->assertSame(['Quantidade indisponível no estoque.'], $exception->errors()['lines']);
        }

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertSame([5, 1], [$ok->fresh()->quantity, $short->fresh()->quantity]);
    }

    public function test_failed_sale_edit_preserves_previous_sale_and_inventory(): void
    {
        $item = Item::factory()->create(['quantity' => 3]);
        $sale = Sale::factory()->withLine($item, 2)->create();

        try {
            $sale->revise(['lines' => [['id' => $sale->lines()->first()->id, 'item_id' => $item->id, 'quantity' => 4, 'unit_value' => '49.90']]]);
            $this->fail('O aumento sem estoque deveria ser recusado.');
        } catch (ValidationException) {
            $this->assertSame(2, $sale->lines()->first()->quantity);
        }

        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_purchase_cannot_be_removed_if_sales_already_used_its_stock(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        $purchase = Purchase::factory()->withLine($item, 5)->create();
        Sale::factory()->withLine($item, 4)->create();

        $this->expectException(ValidationException::class);

        try {
            $purchase->delete();
        } finally {
            $this->assertModelExists($purchase);
            $this->assertSame(1, $item->fresh()->quantity);
        }
    }

    public function test_item_with_sale_lines_cannot_be_deleted(): void
    {
        $item = Item::factory()->create(['quantity' => 3]);
        Sale::factory()->withLine($item)->create();

        $this->expectException(QueryException::class);

        $item->delete();
    }

    public function test_sale_form_prefills_price_registers_multi_item_sale_and_explains_missing_stock(): void
    {
        [$a, $b] = Item::factory()->count(2)->create(['quantity' => 5]);
        Product::factory()->for($a)->create(['sale_price' => '25.00']);
        $this->actingAs(User::factory()->superAdmin()->create());

        // Selecting the item fills the unit price from its Product.
        $component = Livewire::test(CreateSale::class)->fillForm(['lines' => [['quantity' => 2]]]);
        $key = array_key_first($component->get('data.lines'));
        $component->set("data.lines.$key.item_id", $a->id)->assertSet("data.lines.$key.unit_value", '25.00');

        $component->fillForm([
            'sold_at' => '2026-10-22', 'shipping_cost' => '5.00', 'discount' => '2.00',
            'lines' => [['item_id' => $a->id, 'quantity' => 2, 'unit_value' => '25.00'], ['item_id' => $b->id, 'quantity' => 1, 'unit_value' => '10.00']],
        ])
            // Live line totals (quantity × price), then the summary card; HTML variant because ç/− are JSON-escaped otherwise.
            ->assertSeeHtmlInOrder(['R$ 50,00', 'R$ 10,00', 'Subtotal (3 peças)', 'R$ 60,00', '+ Frete', 'R$ 5,00', '− Desconto', 'R$ 2,00', 'Total a receber', 'R$ 63,00'])
            ->call('create')->assertHasNoFormErrors();

        $this->assertSame([3, 4], [$a->fresh()->quantity, $b->fresh()->quantity]);
        $this->assertDatabaseHas('sales', ['total_value' => '63.00']);

        Livewire::test(CreateSale::class)->fillForm([
            'sold_at' => '2026-10-22', 'shipping_cost' => '0.00', 'discount' => '0.00',
            'lines' => [['item_id' => $a->id, 'quantity' => 9, 'unit_value' => '25.00']],
        ])->call('create')->assertHasFormErrors(['lines'])->assertSee('Quantidade indisponível no estoque.');

        $this->assertDatabaseCount('sales', 1);
        $this->assertSame(3, $a->fresh()->quantity);
    }
}
