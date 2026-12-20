<?php

namespace Tests\Feature;

use App\Filament\Painel\Pages\NewSale;
use App\Filament\Resources\Sales\Pages\ListSales;
use App\Models\Item;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovementType;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NewSaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 20)->setTime(10, 0));
    }

    public function test_pos_opens_for_a_role_that_can_create_sales_and_is_forbidden_otherwise(): void
    {
        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'painel', '--option' => 'permissions', '--no-interaction' => true]);
        $seller = Role::findOrCreate('seller', 'web')->givePermissionTo(['ViewAny:Sale', 'Create:Sale']);
        $viewer = Role::findOrCreate('viewer', 'web')->givePermissionTo('ViewAny:Sale');

        $this->actingAs(User::factory()->create()->assignRole($seller))->get('/painel/vendas/nova')->assertSuccessful()->assertSee('Concluir venda');
        $this->actingAs(User::factory()->create()->assignRole($viewer))->get('/painel/vendas/nova')->assertForbidden();
    }

    public function test_concluding_the_ticket_places_the_sale_and_moves_stock(): void
    {
        $item = Item::factory()->create(['quantity' => 5]);
        Product::factory()->for($item)->create(['sale_price' => '54.90']);

        $this->pos()
            ->call('addItem', $item->id)
            ->call('addItem', $item->id)
            ->set('customerName', 'Beatriz L.')
            ->set('shippingCost', '10.00')
            ->call('conclude')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSet('lines', [])
            ->assertSet('customerName', null);

        $sale = Sale::with('lines')->sole();
        $this->assertSame(['Beatriz L.', '119.80'], [$sale->customer_name, $sale->total_value]);
        $this->assertSame([2, '54.90'], [$sale->lines->sole()->quantity, $sale->lines->sole()->unit_value]);
        $this->assertSame(3, $item->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', ['item_id' => $item->id, 'quantity' => -2, 'type' => StockMovementType::Sale->value]);
    }

    public function test_ticket_never_goes_beyond_the_stock(): void
    {
        $item = Item::factory()->create(['quantity' => 1]);

        $this->pos()
            ->call('addItem', $item->id)
            ->call('addItem', $item->id)
            ->call('increment', $item->id)
            ->assertSet("lines.{$item->id}.quantity", 1)
            ->call('decrement', $item->id)
            ->assertSet('lines', []);
    }

    public function test_discount_above_the_total_is_rejected_without_touching_stock(): void
    {
        $item = Item::factory()->create(['quantity' => 4]);

        $this->pos()
            ->call('addItem', $item->id)
            ->set("lines.{$item->id}.unit_value", '20.00')
            ->set('discount', '50.00')
            ->call('conclude')
            ->assertNotified('Não deu para concluir a venda');

        $this->assertSame(0, Sale::count());
        $this->assertSame(4, $item->fresh()->quantity);
    }

    public function test_painel_sales_list_creates_through_the_pos(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/painel/sells')->assertSuccessful()->assertSee(url('/painel/vendas/nova'));
    }

    /** Separate request from the painel one: both panels in one test app would share built navigation. */
    public function test_admin_sales_list_keeps_the_plain_create_form(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/admin/sells')->assertSuccessful()->assertSee(url('/admin/sells/create'))->assertDontSee('vendas/nova');
    }

    public function test_history_shows_canvas_columns_and_filters_by_month_tab(): void
    {
        $december = Sale::factory()->withLine()->create(['sold_at' => '2026-12-05']);
        $november = Sale::factory()->withLine()->create(['sold_at' => '2026-11-12']);
        $october = Sale::factory()->withLine()->create(['sold_at' => '2026-10-01']);
        $this->actingAs(User::factory()->superAdmin()->create());

        $this->get('/painel/sells')->assertSuccessful()
            ->assertSeeInOrder(['Dezembro', 'Novembro', 'Todas'])
            ->assertSeeInOrder(['Cliente', 'Data', 'Itens', 'Total', 'Custo', 'Lucro', 'Margem']);

        Filament::setCurrentPanel(Filament::getPanel('painel'));
        Livewire::test(ListSales::class)
            ->assertCanSeeTableRecords([$december])->assertCanNotSeeTableRecords([$november, $october])
            ->set('activeTab', 'last_month')
            ->assertCanSeeTableRecords([$november])->assertCanNotSeeTableRecords([$december, $october])
            ->set('activeTab', 'all')
            ->assertCanSeeTableRecords([$december, $november, $october]);
    }

    public function test_pos_shows_the_history_below_with_period_pills(): void
    {
        $december = Sale::factory()->withLine()->create(['sold_at' => '2026-12-05']);
        $november = Sale::factory()->withLine()->create(['sold_at' => '2026-11-12']);

        $this->pos()
            ->assertSeeInOrder(['Histórico', 'Dezembro', 'Novembro', 'Todas'])
            ->assertCanSeeTableRecords([$december])->assertCanNotSeeTableRecords([$november])
            ->set('period', 'last_month')
            ->assertCanSeeTableRecords([$november])->assertCanNotSeeTableRecords([$december])
            ->set('period', 'all')
            ->assertCanSeeTableRecords([$december, $november])
            ->set('period', 'bogus')
            ->assertSet('period', 'this_month');
    }

    public function test_sidebar_vendas_opens_the_pos_or_the_history_for_view_only_roles(): void
    {
        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'painel', '--option' => 'permissions', '--no-interaction' => true]);
        $viewer = Role::findOrCreate('viewer', 'web')->givePermissionTo('ViewAny:Sale');

        $this->actingAs(User::factory()->superAdmin()->create())->get('/painel')
            ->assertSee('href="'.url('/painel/vendas/nova').'"', escape: false);
        $this->actingAs(User::factory()->create()->assignRole($viewer))->get('/painel/sells')
            ->assertSuccessful()->assertDontSee('href="'.url('/painel/vendas/nova').'"', escape: false);
    }

    private function pos(): Testable
    {
        Filament::setCurrentPanel(Filament::getPanel('painel'));

        return Livewire::actingAs(User::factory()->superAdmin()->create())->test(NewSale::class);
    }
}
