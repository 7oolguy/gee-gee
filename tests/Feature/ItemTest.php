<?php

namespace Tests\Feature;

use App\Filament\Resources\Items\Actions\AdjustStockAction;
use App\Filament\Resources\Items\Pages\EditItem;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Purchase;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_items_list(): void
    {
        $user = User::factory()->superAdmin()->create();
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

        $purchase = Purchase::factory()->withLine($item, 2)->create();

        $this->assertCount(1, $item->images);
        $this->assertEquals($image->id, $item->primaryImage->id);
        $this->assertCount(1, $item->purchaseItems);
        $this->assertEquals($purchase->id, $item->purchaseItems->first()->purchase_id);
    }

    public function test_edit_page_shows_stock_card_with_cost_figures_and_restock_badge(): void
    {
        $item = Item::factory()->create(['quantity' => 2]);
        $item->forceFill(['average_cost' => '12.50'])->save();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get("/admin/items/{$item->id}/edit")
            ->assertSuccessful()
            ->assertSeeInOrder(['Em estoque agora', 'Repor já', '2', 'Custo médio', 'R$ 12,50', 'Valor em estoque', 'R$ 25,00']);
    }

    public function test_stock_card_has_no_restock_badge_above_the_threshold(): void
    {
        $item = Item::factory()->create(['quantity' => Item::LOW_STOCK_THRESHOLD + 1]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get("/admin/items/{$item->id}/edit")
            ->assertSee('Em estoque agora')
            ->assertDontSee('Repor já');
    }

    #[TestWith([10, 'set', '4', 4])]
    #[TestWith([10, 'delta', '-3', 7])]
    #[TestWith([2, 'delta', '-5', -3])]
    #[TestWith([10, 'delta', '', null])]
    public function test_adjust_stock_previews_the_resulting_quantity(int $current, string $mode, string $amount, ?int $expected): void
    {
        $this->assertSame($expected, AdjustStockAction::resultingQuantity($current, $mode, $amount));
    }

    public function test_adjust_stock_modal_shows_the_resulting_quantity_for_the_record(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->superAdmin()->create());
        $item = Item::factory()->create(['quantity' => 4]);

        Livewire::test(EditItem::class, ['record' => $item->getKey()])
            ->mountAction('adjustStock')
            ->fillForm(['mode' => 'delta', 'amount' => '-1'])
            ->assertMountedActionModalSee('Fica com 3 unidades.')
            ->fillForm(['amount' => '-9'])
            ->assertMountedActionModalSee('o estoque não pode ficar negativo');
    }
}
