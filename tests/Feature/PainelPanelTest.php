<?php

namespace Tests\Feature;

use App\Filament\Painel\Widgets\LatestSales;
use App\Filament\Painel\Widgets\LowStockItems;
use App\Filament\Painel\Widgets\MonthOverview;
use App\Models\Item;
use App\Models\Sale;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PainelPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 20)->setTime(9, 0));
    }

    public function test_guest_is_sent_to_the_painel_login(): void
    {
        $this->get('/painel')->assertRedirect('/painel/login');
    }

    public function test_user_without_role_cannot_enter_the_painel(): void
    {
        $this->actingAs(User::factory()->create())->get('/painel')->assertForbidden();
    }

    public function test_super_admin_sees_the_greeting_and_canvas_navigation(): void
    {
        Item::factory()->create(['quantity' => 1]);

        $this->actingAs(User::factory()->superAdmin()->create(['name' => 'Geeily Silva']))
            ->get('/painel')
            ->assertSuccessful()
            ->assertSee('Bom dia, Geeily')
            ->assertSeeInOrder(['Painel', 'Estoque', '1 baixo', 'Compras', 'Vendas', 'Anúncios e preços', 'Equipe', 'Pessoas', 'Papéis e permissões']);
    }

    public function test_sidebar_items_keep_the_same_icon_when_active(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())->get('/painel')->assertSuccessful();

        $items = collect(Filament::getPanel('painel')->getNavigation())
            ->flatMap(fn (NavigationGroup $group): array => collect($group->getItems())->all())
            ->filter(fn (NavigationItem $item): bool => $item->getLabel() !== 'Painel');

        $this->assertNotEmpty($items);
        $items->each(fn (NavigationItem $item) => $this->assertSame($item->getIcon(), $item->getActiveIcon(), $item->getLabel()));
    }

    public function test_sidebar_shows_the_user_card_with_role_and_logout(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create(['name' => 'Geeissy Souza']))
            ->get('/painel')
            ->assertSuccessful()
            ->assertSeeInOrder(['gg-user-card', 'Geeissy Souza', 'Super admin', 'action="'.url('/painel/logout').'"'], escape: false)
            ->assertDontSee('fi-topbar', escape: false);
    }

    public function test_logout_button_signs_the_user_out(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->post('/painel/logout')
            ->assertRedirect();

        $this->assertGuest();
    }

    /** Widgets load lazily, so the page is checked for which widgets it mounts, not for their rows. */
    public function test_role_only_sees_navigation_and_widgets_it_has_permissions_for(): void
    {
        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'painel', '--option' => 'permissions', '--no-interaction' => true]);
        $role = Role::findOrCreate('stock_clerk', 'web')->givePermissionTo('ViewAny:Item');

        $this->actingAs(User::factory()->create()->assignRole($role))
            ->get('/painel')
            ->assertSuccessful()
            ->assertSee('Estoque')
            ->assertSee(class_basename(LowStockItems::class))
            ->assertDontSee('Vendas')
            ->assertDontSee(class_basename(MonthOverview::class))
            ->assertDontSee(class_basename(LatestSales::class));
    }

    public function test_dashboard_lists_show_low_stock_items_and_latest_sales(): void
    {
        $low = Item::factory()->create(['quantity' => 1]);
        $plenty = Item::factory()->create(['quantity' => 50]);
        $sale = Sale::factory()->withLine($plenty)->create(['sold_at' => '2026-12-19']);
        Filament::setCurrentPanel(Filament::getPanel('painel'));
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(LowStockItems::class)->assertCanSeeTableRecords([$low])->assertCanNotSeeTableRecords([$plenty]);
        Livewire::test(LatestSales::class)->assertCanSeeTableRecords([$sale]);
    }

    public function test_low_stock_keeps_active_items_at_or_below_the_threshold(): void
    {
        $atThreshold = Item::factory()->create(['quantity' => Item::LOW_STOCK_THRESHOLD]);
        $empty = Item::factory()->create(['quantity' => 0]);
        Item::factory()->create(['quantity' => Item::LOW_STOCK_THRESHOLD + 1]);
        Item::factory()->create(['quantity' => 1, 'is_active' => false]);

        $this->assertSame([$empty->id, $atThreshold->id], Item::query()->lowStock()->pluck('id')->all());
    }

    public function test_month_overview_compares_revenue_with_the_previous_month(): void
    {
        Sale::factory()->withLine(unitValue: '100.00')->create(['sold_at' => '2026-11-10']);
        Sale::factory()->withLine(unitValue: '112.00')->create(['sold_at' => '2026-12-05']);
        Filament::setCurrentPanel(Filament::getPanel('painel'));

        Livewire::actingAs(User::factory()->superAdmin()->create())
            ->test(MonthOverview::class)
            ->assertSee('Faturamento em dezembro')
            ->assertSee('R$ 112,00')
            ->assertSee('▲ 12% vs. novembro');
    }

    public function test_month_overview_has_no_percentage_when_last_month_had_no_revenue(): void
    {
        Sale::factory()->withLine(unitValue: '50.00')->create(['sold_at' => '2026-12-05']);
        Filament::setCurrentPanel(Filament::getPanel('painel'));

        Livewire::actingAs(User::factory()->superAdmin()->create())
            ->test(MonthOverview::class)
            ->assertSee('sem base em novembro')
            ->assertDontSee('vs. novembro');
    }
}
