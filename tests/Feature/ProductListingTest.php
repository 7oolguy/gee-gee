<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Item;
use App\Models\Product;
use App\Models\User;
use App\Money;
use App\ProfitSimulation;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductListingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_card_shows_price_profit_and_margin_from_the_simulation(): void
    {
        $product = $this->listing(averageCost: '20.00', price: '50.00', targetMargin: '30.00');
        $expected = ProfitSimulation::calculate(unitCost: 2000, salePrice: 5000, packagingCost: 200, feeBasisPoints: 1000, targetMarginBasisPoints: 3000);

        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ListProducts::class)
            ->assertCanSeeTableRecords([$product])
            ->assertSeeInOrder(['R$ 50,00', Money::format($expected['profit']), number_format($expected['margin'], 0, ',', '.').'%'])
            ->assertSee('Ajustar preço')
            ->assertDontSee('Abaixo da meta');
    }

    public function test_listing_below_its_target_shows_the_warning_and_suggested_price(): void
    {
        $product = $this->listing(averageCost: '20.00', price: '50.00', targetMargin: '50.00');
        $expected = ProfitSimulation::calculate(unitCost: 2000, salePrice: 5000, packagingCost: 200, feeBasisPoints: 1000, targetMarginBasisPoints: 5000);

        $this->assertTrue($product->isBelowTargetMargin());
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ListProducts::class)
            ->assertSee('Abaixo da meta de 50% · sugerido '.Money::format($expected['target_price']))
            ->assertSee('Revisar preço');
    }

    public function test_tabs_filter_by_catalogue_state_and_margin(): void
    {
        $active = $this->listing(averageCost: '10.00', price: '50.00', targetMargin: '30.00', isActive: true);
        $paused = $this->listing(averageCost: '10.00', price: '50.00', targetMargin: '30.00', isActive: false);
        $belowTarget = $this->listing(averageCost: '45.00', price: '50.00', targetMargin: '30.00', isActive: true);
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ListProducts::class)
            ->set('activeTab', 'active')->assertCanSeeTableRecords([$active, $belowTarget])->assertCanNotSeeTableRecords([$paused])
            ->set('activeTab', 'paused')->assertCanSeeTableRecords([$paused])->assertCanNotSeeTableRecords([$active, $belowTarget])
            ->set('activeTab', 'below_target')->assertCanSeeTableRecords([$belowTarget])->assertCanNotSeeTableRecords([$active, $paused]);
    }

    public function test_catalogue_toggle_only_changes_for_users_allowed_to_update(): void
    {
        $product = $this->listing(averageCost: '10.00', price: '50.00', targetMargin: '30.00', isActive: false);

        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--no-interaction' => true]);
        $viewer = User::factory()->create()->assignRole(Role::findOrCreate('catalog_viewer', 'web')->givePermissionTo('ViewAny:Product'));

        $this->actingAs($viewer);
        Livewire::test(ListProducts::class)->call('updateTableColumnState', 'is_active', (string) $product->getKey(), true);
        $this->assertFalse($product->refresh()->is_active);

        $this->actingAs(User::factory()->superAdmin()->create());
        Livewire::test(ListProducts::class)->call('updateTableColumnState', 'is_active', (string) $product->getKey(), true);
        $this->assertTrue($product->refresh()->is_active);
    }

    public function test_items_without_listing_link_to_a_prefilled_create_form(): void
    {
        $unlisted = Item::factory()->create(['name' => 'Chaveiro Laço', 'description' => 'Laço de cetim']);
        $this->listing(averageCost: '10.00', price: '50.00', targetMargin: '30.00');
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ListProducts::class)
            ->assertSee('Itens sem anúncio')
            ->assertSee('Chaveiro Laço · anunciar')
            ->assertSeeHtml('loja/create?item='.$unlisted->id);

        Livewire::withQueryParams(['item' => $unlisted->id])->test(CreateProduct::class)
            ->assertSchemaStateSet(['item_id' => $unlisted->id, 'title' => 'Chaveiro Laço', 'description' => 'Laço de cetim']);
    }

    public function test_item_that_already_has_a_listing_is_not_prefilled_nor_accepted(): void
    {
        $listed = $this->listing(averageCost: '10.00', price: '50.00', targetMargin: '30.00')->item;
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::withQueryParams(['item' => $listed->id])->test(CreateProduct::class)
            ->assertSchemaStateSet(['item_id' => null])
            ->fillForm(['item_id' => $listed->id, 'title' => 'Duplicado', 'sale_price' => '10.00'])
            ->call('create')
            ->assertHasFormErrors(['item_id' => 'unique']);

        $this->assertSame(1, Product::query()->count());
    }

    /** A listing whose item costs $averageCost on average, with R$ 2,00 packaging and a 10% fee. */
    private function listing(string $averageCost, string $price, string $targetMargin, bool $isActive = true): Product
    {
        $item = Item::factory()->create(['quantity' => 5]);
        $item->forceFill(['average_cost' => $averageCost])->save();

        return Product::factory()->for($item)->create([
            'sale_price' => $price,
            'packaging_cost' => '2.00',
            'fee_percent' => '10.00',
            'target_margin' => $targetMargin,
            'is_active' => $isActive,
        ]);
    }
}
