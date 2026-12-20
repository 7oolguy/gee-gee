<?php

namespace Tests\Feature;

use App\Filament\Resources\Items\Pages\CreateItem;
use App\Filament\Resources\Items\Pages\EditItem;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\StockMovementType;
use App\Models\User;
use App\Stock;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<int> */
    private function quantities(Item $item, StockMovementType $type): array
    {
        return $item->movements()->where('type', $type)->reorder('id')->pluck('quantity')->all();
    }

    /** @param list<array{0: Item, 1: int}> $lines */
    private function lines(array $lines, ?Model $order = null): array
    {
        $ids = $order?->lines()->pluck('id')->all() ?? [];

        return array_map(fn (array $line, int $i): array => [
            'id' => $ids[$i] ?? null, 'item_id' => $line[0]->id, 'quantity' => $line[1], 'unit_value' => '10.00',
        ], $lines, array_keys($lines));
    }

    public function test_purchase_create_edit_and_delete_write_compensating_movements(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        $purchase = Purchase::place(['supplier' => 'Fornecedor', 'purchased_at' => '2026-11-03', 'lines' => $this->lines([[$item, 5]])]);

        $first = $item->movements()->first();
        $this->assertSame('purchase', $first->source_type);
        $this->assertSame($purchase->id, $first->source_id);
        $this->assertNull($first->reason);
        $this->assertSame('2026-11-03', $first->occurred_at->toDateString(), 'stamped with the purchase date, not the save time');

        $purchase->revise(['lines' => $this->lines([[$item, 8]], $purchase)]);
        $purchase->revise(['lines' => $this->lines([[$item, 6]], $purchase)]);
        $this->assertSame([5, 3, -2], $this->quantities($item, StockMovementType::Purchase));
        $this->assertSame('Correção da compra', $item->movements()->reorder('id')->get()[1]->reason);

        $purchase->delete();
        $this->assertSame([5, 3, -2, -6], $this->quantities($item, StockMovementType::Purchase));
        $this->assertSame(0, $item->fresh()->quantity);
        $this->assertSame(4, $item->movements()->count(), 'history survives the deletion of its source');
        $this->assertSame("Compra #{$purchase->id} (excluída)", $item->movements()->first()->getSourceLabel());
    }

    public function test_sale_create_edit_and_delete_write_compensating_movements(): void
    {
        $item = Item::factory()->create(['quantity' => 10]);
        $sale = Sale::place(['sold_at' => '2026-11-05', 'lines' => $this->lines([[$item, 2]])]);
        $sale->revise(['lines' => $this->lines([[$item, 5]], $sale)]);
        $sale->revise(['lines' => $this->lines([[$item, 4]], $sale)]);
        $this->assertSame([-2, -3, 1], $this->quantities($item, StockMovementType::Sale));
        $this->assertSame(6, $item->fresh()->quantity);

        $sale->delete();
        $this->assertSame([-2, -3, 1, 4], $this->quantities($item, StockMovementType::Sale));
        $this->assertSame('Venda excluída', $item->movements()->reorder('id')->get()->last()->reason);
        $this->assertSame(10, $item->fresh()->quantity);
    }

    public function test_changing_the_item_of_a_sale_line_moves_stock_between_items(): void
    {
        [$a, $b] = Item::factory()->count(2)->create(['quantity' => 10]);
        $sale = Sale::place(['sold_at' => '2026-11-05', 'lines' => $this->lines([[$a, 3]])]);
        $sale->revise(['lines' => $this->lines([[$b, 3]], $sale)]);

        $this->assertSame(10, $a->fresh()->quantity);
        $this->assertSame(7, $b->fresh()->quantity);
        $this->assertSame([-3, 3], $this->quantities($a, StockMovementType::Sale));
    }

    public function test_stock_never_goes_negative_and_nothing_is_recorded(): void
    {
        $item = Item::factory()->create(['quantity' => 1]);
        $before = StockMovement::count();

        $this->assertThrows(fn () => Sale::place(['sold_at' => '2026-11-05', 'lines' => $this->lines([[$item, 2]])]), ValidationException::class);
        $this->assertThrows(fn () => Stock::adjust($item, -2, 'Perda'), ValidationException::class);
        $this->assertSame(1, $item->fresh()->quantity);
        $this->assertSame($before, StockMovement::count());
        $this->assertSame(0, Sale::count(), 'the refused sale is rolled back with its stock movement');
    }

    public function test_adjustment_requires_a_reason(): void
    {
        $item = Item::factory()->create(['quantity' => 3]);

        $this->assertThrows(fn () => Stock::adjust($item, 2, '  '), ValidationException::class);

        Stock::adjustTo($item, 10, 'Contagem física');
        $movement = $item->movements()->first();
        $this->assertSame(10, $item->fresh()->quantity);
        $this->assertSame(7, $movement->quantity);
        $this->assertSame(StockMovementType::Adjustment, $movement->type);
        $this->assertSame('Contagem física', $movement->reason);
        $this->assertNull($movement->source_type);
    }

    public function test_adjust_stock_action_and_read_only_quantity_in_admin(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->superAdmin()->create());
        $item = Item::factory()->create(['quantity' => 4]);

        $page = Livewire::test(EditItem::class, ['record' => $item->getKey()]);
        $page->callAction('adjustStock', ['mode' => 'delta', 'amount' => -1, 'reason' => ''])
            ->assertHasActionErrors(['reason' => 'required']);
        $page = Livewire::test(EditItem::class, ['record' => $item->getKey()]);
        $page->callAction('adjustStock', ['mode' => 'set', 'amount' => 9, 'reason' => 'Contagem física']);
        $this->assertSame(9, $item->fresh()->quantity);

        $page->fillForm(['name' => 'Novo nome', 'quantity' => 500])->call('save');
        $this->assertSame(9, $item->fresh()->quantity);

        Livewire::test(CreateItem::class)
            ->fillForm(['name' => 'Camiseta', 'slug' => 'camiseta', 'initial_stock' => 12])
            ->call('create')->assertHasNoFormErrors();
        $created = Item::where('slug', 'camiseta')->first();
        $this->assertSame(12, $created->quantity);
        $this->assertSame('Estoque inicial', $created->movements()->first()->reason);
    }

    public function test_drift_command_reports_and_fixes(): void
    {
        $ok = Item::factory()->create(['quantity' => 5]);
        $drifting = Item::factory()->create(['quantity' => 5]);
        $drifting->forceFill(['quantity' => 9])->save();

        $this->artisan('stock:check')->assertFailed()->expectsOutputToContain('1 item(ns) com divergência');
        $this->artisan('stock:check --fix')->assertSuccessful();

        $this->assertSame(5, $drifting->fresh()->quantity);
        $this->assertSame(5, $ok->fresh()->quantity);
        $this->artisan('stock:check')->assertSuccessful()->expectsOutputToContain('nenhuma divergência');
    }

    public function test_seeded_data_has_no_drift(): void
    {
        $this->seed();

        $this->assertTrue(Stock::drift()->isEmpty());
    }
}
