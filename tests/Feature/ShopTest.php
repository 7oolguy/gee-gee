<?php

namespace Tests\Feature;

use App\Filament\Resources\Items\Pages\ListItems;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_guest_cannot_access_shop(): void
    {
        $this->get('/admin/loja')->assertRedirect('/admin/login');
    }

    public function test_shop_lists_catalog_separately_from_inventory(): void
    {
        $product = Product::factory()->create(['title' => 'Kit de presentes']);
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)->get('/admin/loja')->assertSuccessful()->assertSee('Kit de presentes');
        $this->get('/admin/loja/create')->assertSuccessful()->assertSee('Vamos testar o preço?');
        $this->get('/admin/loja/'.$product->id.'/edit')->assertSuccessful()->assertSee('Quanto custou comprar?');
    }

    public function test_catalog_saves_selected_item_photos_and_does_not_change_stock(): void
    {
        $user = User::factory()->superAdmin()->create();
        $item = Item::factory()->create(['quantity' => 7]);
        $image = ItemImage::factory()->for($item)->create();
        $this->actingAs($user);

        Livewire::test(CreateProduct::class)->fillForm([
            'item_id' => $item->id,
            'title' => 'Presente especial',
            'sale_price' => '49.90',
            'images' => [$image->id],
            'is_active' => true,
        ])->call('create')->assertHasNoFormErrors();

        $product = Product::query()->sole();
        $this->assertSame('49.90', $product->sale_price);
        $this->assertSame([$image->id], $product->images->modelKeys());
        $this->assertSame(7, $item->fresh()->quantity);
    }

    public function test_catalog_rejects_photos_from_another_item(): void
    {
        $user = User::factory()->superAdmin()->create();
        $item = Item::factory()->create();
        $foreignImage = ItemImage::factory()->create();
        $this->actingAs($user);

        Livewire::test(CreateProduct::class)->fillForm([
            'item_id' => $item->id,
            'title' => 'Anúncio',
            'sale_price' => '49.90',
            'images' => [$foreignImage->id],
            'is_active' => true,
        ])->call('create')->assertHasFormErrors(['images']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_simulator_card_handles_no_revenue_and_a_loss(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        Purchase::factory()->withLine($item, 2, '20.00')->create();
        $product = Product::factory()->for($item)->create(['sale_price' => '0.00']);
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->assertSee('Preço ideal para 30% de lucro')
            ->assertSee('Digite um preço')
            ->assertDontSee('Prejuízo')
            ->set('data.simulation_price', '10.00')
            ->assertSee('Vendendo a R$ 10,00')
            ->assertSee('Prejuízo')
            ->assertSee('−R$ 10,00');
    }

    public function test_simulator_shows_the_ideal_price_and_tests_it(): void
    {
        $item = Item::factory()->create(['quantity' => 5]);
        Purchase::factory()->withLine($item, 1, '70.00')->create();
        $product = Product::factory()->for($item)->create(['sale_price' => '0.00', 'packaging_cost' => '0.00', 'shipping_cost' => '0.00', 'other_cost' => '0.00', 'fee_percent' => '0.00', 'target_margin' => '30.00']);
        $this->actingAs(User::factory()->superAdmin()->create());

        // Cost 70, no other costs, 30% margin: 70 / 0.7 = 100.
        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->assertSee('R$ 100,00')
            ->assertSee('Abaixo de R$ 70,00 você tem prejuízo.')
            ->assertSeeInOrder(['30% da venda =', 'R$ 30,00', 'de lucro por unidade, vendendo a R$ 100,00'])
            ->set('data.simulation_quantity', 2)
            ->assertSeeInOrder(['30% da venda =', 'R$ 60,00', 'de lucro por pedido de 2 unidades, vendendo a R$ 100,00'])
            ->set('data.simulation_quantity', 1)
            ->callAction(TestAction::make('useSuggestedPrice')->schemaComponent('profit-simulation.profit-simulation-actions'))
            ->assertFormSet(['simulation_price' => '100.00'])
            ->assertSee('Sobra de lucro')
            ->assertSee('atingiu a meta');
    }

    public function test_simulator_uses_weighted_cost_and_allows_old_purchase_and_manual_scenarios(): void
    {
        $user = User::factory()->superAdmin()->create();
        $item = Item::factory()->create(['quantity' => 0]);
        $oldPurchase = Purchase::factory()->withLine($item, 2, '10.00')->create(['shipping_cost' => '4.00', 'discount' => '2.00', 'purchased_at' => '2026-01-10']);
        Purchase::factory()->withLine($item, 8, '20.00')->create(['shipping_cost' => '10.00', 'discount' => '2.00', 'purchased_at' => '2026-10-10']);
        $old = $oldPurchase->lines()->first();
        $product = Product::factory()->for($item)->create(['sale_price' => '30.00']);
        $this->actingAs($user);

        $component = Livewire::test(EditProduct::class, ['record' => $product->id]);
        $component->assertFormSet(['source_quantity' => 10, 'source_total' => '190.00']);
        $component->assertSee('R$ 19,00');
        $component->set('data.cost_source', (string) $old->id)
            ->assertFormSet(['source_quantity' => 2, 'source_unit_value' => '10.00', 'source_shipping_cost' => '4.00', 'source_discount' => '2.00', 'source_total' => '22.00']);
        $component->set('data.source_unit_value', '12.00')->assertFormSet(['source_total' => '26.00']);
        $component->set('data.simulation_price', '40.00')->call('save')->assertHasNoFormErrors();

        $this->assertSame('30.00', $product->fresh()->sale_price);
        $this->assertSame('10.00', $old->fresh()->unit_value);
        $this->assertSame(10, $item->fresh()->quantity);

        $component->callAction(TestAction::make('applySimulatedPrice')->schemaComponent('profit-simulation.profit-simulation-actions'))
            ->assertFormSet(['sale_price' => '40.00'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('40.00', $product->fresh()->sale_price);

        $component->set('data.cost_source', 'manual')
            ->set('data.source_quantity', 2)
            ->set('data.source_unit_value', '10.00')
            ->set('data.source_shipping_cost', '6.00')
            ->set('data.source_discount', '2.00')
            ->assertFormSet(['source_total' => '24.00']);
    }

    public function test_inventory_lists_purchased_sold_and_remaining_quantities(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        Purchase::factory()->withLine($item, 10)->create();
        Sale::factory()->withLine($item, 3)->create();
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ListItems::class)
            ->assertTableColumnStateSet('purchase_items_sum_quantity', 10, $item)
            ->assertTableColumnStateSet('sale_items_sum_quantity', 3, $item)
            ->assertTableColumnStateSet('quantity', 7, $item);
    }
}
