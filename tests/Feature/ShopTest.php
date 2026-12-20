<?php

namespace Tests\Feature;

use App\Filament\Resources\Items\Pages\ListItems;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Sells\Pages\CreateSells;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sells;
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
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/loja')->assertSuccessful()->assertSee('Kit de presentes');
        $this->get('/admin/loja/create')->assertSuccessful()->assertSee('Vamos testar o preço?');
        $this->get('/admin/loja/'.$product->id.'/edit')->assertSuccessful()->assertSee('Quanto custou comprar?');
    }

    public function test_catalog_saves_selected_item_photos_and_does_not_change_stock(): void
    {
        $user = User::factory()->create();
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
        $user = User::factory()->create();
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

    public function test_simulator_uses_weighted_cost_and_allows_old_purchase_and_manual_scenarios(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->create(['quantity' => 0]);
        $old = Purchase::factory()->for($item)->create([
            'quantity' => 2, 'unit_value' => '10.00', 'shipping_cost' => '4.00', 'discount' => '2.00', 'purchased_at' => '2026-01-10',
        ]);
        Purchase::factory()->for($item)->create([
            'quantity' => 8, 'unit_value' => '20.00', 'shipping_cost' => '10.00', 'discount' => '2.00', 'purchased_at' => '2026-10-10',
        ]);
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

        $component->callAction(TestAction::make('applySimulatedPrice')->schemaComponent('profit-simulation'))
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

    public function test_sale_form_registers_sale_and_reduces_inventory(): void
    {
        $item = Item::factory()->create(['quantity' => 5]);
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateSells::class)->fillForm([
            'item_id' => $item->id, 'quantity' => 2, 'unit_value' => '25.00',
            'shipping_cost' => '5.00', 'discount' => '2.00', 'sold_at' => '2026-10-22',
        ])->call('create')->assertHasNoFormErrors();

        $this->assertSame(3, $item->fresh()->quantity);
        $this->assertDatabaseHas('sells', ['item_id' => $item->id, 'total_value' => '53.00']);
    }

    public function test_sale_form_explains_insufficient_stock_without_saving_sale(): void
    {
        $item = Item::factory()->create(['quantity' => 1]);
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateSells::class)->fillForm([
            'item_id' => $item->id, 'quantity' => 2, 'unit_value' => '25.00',
            'shipping_cost' => '0.00', 'discount' => '0.00', 'sold_at' => '2026-10-22',
        ])->call('create')->assertHasFormErrors(['quantity'])->assertSee('Quantidade indisponível no estoque.');

        $this->assertDatabaseCount('sells', 0);
        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_inventory_lists_purchased_sold_and_remaining_quantities(): void
    {
        $item = Item::factory()->create(['quantity' => 0]);
        Purchase::factory()->for($item)->create(['quantity' => 10]);
        Sells::factory()->for($item)->create(['quantity' => 3]);
        $this->actingAs(User::factory()->create());

        Livewire::test(ListItems::class)
            ->assertTableColumnStateSet('purchases_sum_quantity', 10, $item)
            ->assertTableColumnStateSet('sales_sum_quantity', 3, $item)
            ->assertTableColumnStateSet('quantity', 7, $item);
    }
}
