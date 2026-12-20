<?php

namespace Tests\Feature;

use App\Filament\Resources\Purchases\Pages\CreatePurchase;
use App\Filament\Resources\Purchases\Pages\EditPurchase;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_purchases_list(): void
    {
        $user = User::factory()->superAdmin()->create();
        $purchases = Purchase::factory()->count(2)->withLine()->create();

        $response = $this->actingAs($user)->get('/admin/purchases');

        $response->assertSuccessful();
        foreach ($purchases as $purchase) {
            $response->assertSee($purchase->supplier);
        }
    }

    public function test_purchase_allocates_shipping_and_discount_over_lines_and_restocks_every_item(): void
    {
        $a = Item::factory()->create(['quantity' => 1]);
        $b = Item::factory()->create(['quantity' => 0]);

        $purchase = Purchase::place([
            'supplier' => 'Tech Distributor Inc', 'purchased_at' => '2026-10-01', 'shipping_cost' => '10.00', 'discount' => '1.00',
            'lines' => [
                ['item_id' => $a->id, 'quantity' => 1, 'unit_value' => '10.00'],
                ['item_id' => $b->id, 'quantity' => 2, 'unit_value' => '10.00'],
            ],
        ]);

        $this->assertSame('39.00', $purchase->total_value);
        $lines = $purchase->lines()->get();
        $this->assertSame(['3.33', '6.67'], $lines->pluck('shipping_share')->all());
        $this->assertSame(['0.33', '0.67'], $lines->pluck('discount_share')->all());
        $this->assertSame(['13.00', '26.00'], $lines->pluck('total_value')->all());
        $this->assertSame($purchase->total_value, number_format((float) $lines->sum('total_value'), 2, '.', ''));
        $this->assertSame(2, $a->fresh()->quantity);
        $this->assertSame(2, $b->fresh()->quantity);
    }

    public function test_editing_handles_added_removed_changed_item_and_changed_quantity_lines(): void
    {
        [$a, $b, $c] = Item::factory()->count(3)->create(['quantity' => 0]);
        $purchase = Purchase::factory()->withLine($a, 5)->withLine($b, 3)->create();
        [$lineA, $lineB] = $purchase->lines()->get()->all();

        $purchase->revise(['lines' => [
            ['id' => $lineA->id, 'item_id' => $a->id, 'quantity' => 2, 'unit_value' => '10.00'], // quantity changed
            ['id' => $lineB->id, 'item_id' => $c->id, 'quantity' => 3, 'unit_value' => '10.00'], // item changed
            ['item_id' => $b->id, 'quantity' => 4, 'unit_value' => '10.00'], // added
        ]]);

        $this->assertSame([2, 4, 3], [$a->fresh()->quantity, $b->fresh()->quantity, $c->fresh()->quantity]);

        $purchase->revise(['lines' => [['id' => $lineA->id, 'item_id' => $a->id, 'quantity' => 2, 'unit_value' => '10.00']]]); // others removed

        $this->assertSame([2, 0, 0], [$a->fresh()->quantity, $b->fresh()->quantity, $c->fresh()->quantity]);
        $this->assertSame(1, $purchase->lines()->count());

        $purchase->delete();

        $this->assertSame(0, $a->fresh()->quantity);
        $this->assertDatabaseCount('purchase_items', 0);
    }

    public function test_header_only_edit_keeps_stock_and_reallocates_shipping(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        $purchase = Purchase::factory()->withLine($item, 2, '10.00')->create();

        $purchase->revise(['shipping_cost' => '5.00']);

        $this->assertSame(2, $item->fresh()->quantity);
        $this->assertSame('25.00', $purchase->fresh()->total_value);
        $this->assertSame('5.00', $purchase->lines()->first()->shipping_share);
    }

    public function test_purchase_cannot_shrink_or_be_deleted_when_stock_would_go_negative(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        $purchase = Purchase::factory()->withLine($item, 5)->create();
        $item->update(['quantity' => 1]); // four units were sold meanwhile

        foreach ([fn () => $purchase->delete(), fn () => $purchase->revise(['lines' => [['id' => $purchase->lines()->first()->id, 'item_id' => $item->id, 'quantity' => 1, 'unit_value' => '10.00']]])] as $attempt) {
            try {
                $attempt();
                $this->fail('A operação deveria ser recusada.');
            } catch (ValidationException $exception) {
                $this->assertSame(['Esta alteração deixaria o estoque negativo. Confira as vendas antes de alterar a compra.'], $exception->errors()['lines']);
            }
        }

        $this->assertModelExists($purchase);
        $this->assertSame(1, $item->fresh()->quantity);
        $this->assertSame(5, $purchase->lines()->first()->quantity);
    }

    public function test_invalid_purchase_is_rejected_without_side_effects(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);

        foreach ([[], [['item_id' => $item->id, 'quantity' => 0, 'unit_value' => '1.00']], [['item_id' => $item->id, 'quantity' => 1, 'unit_value' => '-1.00']]] as $lines) {
            try {
                Purchase::place(['supplier' => 'X', 'purchased_at' => '2026-10-01', 'lines' => $lines]);
                $this->fail('A compra inválida deveria ser recusada.');
            } catch (ValidationException) {
            }
        }

        try {
            Purchase::place(['supplier' => 'X', 'purchased_at' => '2026-10-01', 'discount' => '50.00', 'lines' => [['item_id' => $item->id, 'quantity' => 1, 'unit_value' => '10.00']]]);
            $this->fail('O desconto acima do total deveria ser recusado.');
        } catch (ValidationException $exception) {
            $this->assertSame(['Confira a quantidade e os valores da compra.'], $exception->errors()['lines']);
        }

        $this->assertDatabaseCount('purchases', 0);
        $this->assertSame(0, $item->fresh()->quantity);
    }

    public function test_purchase_form_creates_and_edits_multi_item_purchase(): void
    {
        [$a, $b] = Item::factory()->count(2)->create(['quantity' => 0]);
        $this->actingAs(User::factory()->superAdmin()->create());

        $create = Livewire::test(CreatePurchase::class)->fillForm([
            'supplier' => 'Shopee', 'purchased_at' => '2026-10-22', 'shipping_cost' => '6.00', 'discount' => '0.00',
            'lines' => [
                ['item_id' => $a->id, 'quantity' => 1, 'unit_value' => '10.00'],
                ['item_id' => $b->id, 'quantity' => 2, 'unit_value' => '20.00'],
            ],
        ])
            // Live table cells (HTML variant: the plain one checks the JSON payload, where ç is escaped): each line's freight share, total and unit cost; then the summary card.
            ->assertSeeHtmlInOrder(['R$ 1,20', 'R$ 0,00', 'R$ 11,20', 'R$ 11,20', 'R$ 4,80', 'R$ 0,00', 'R$ 44,80', 'R$ 22,40'])
            ->assertSeeHtmlInOrder(['Subtotal (3 peças)', 'R$ 50,00', '+ Frete', 'R$ 6,00', 'Total da compra', 'R$ 56,00'])
            ->call('create')->assertHasNoFormErrors();

        $purchase = Purchase::firstOrFail();
        $this->assertSame('56.00', $purchase->total_value);
        $this->assertSame([1, 2], [$a->fresh()->quantity, $b->fresh()->quantity]);

        Livewire::test(EditPurchase::class, ['record' => $purchase->id])
            ->assertFormSet(fn (array $state) => count($state['lines']) === 2)
            ->fillForm(['lines' => [['id' => $purchase->lines()->first()->id, 'item_id' => $a->id, 'quantity' => 3, 'unit_value' => '10.00']]])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame([3, 0], [$a->fresh()->quantity, $b->fresh()->quantity]);
    }
}
