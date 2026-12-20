<?php

namespace Tests\Feature;

use App\Filament\Painel\Pages\Reports;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
use App\ProfitReport;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private Item $mug;

    private Item $candle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 20)->setTime(10, 0));

        // Average costs: mug R$ 20, candle R$ 10.
        $this->mug = Item::factory()->create(['name' => 'Caneca', 'quantity' => 0]);
        $this->candle = Item::factory()->create(['name' => 'Vela', 'quantity' => 0]);
        Purchase::factory()->withLine($this->mug, 10, '20.00')->create(['purchased_at' => '2026-10-01']);
        Purchase::factory()->withLine($this->candle, 10, '10.00')->create(['purchased_at' => '2026-10-01']);
    }

    public function test_reports_open_for_roles_that_see_sales_only(): void
    {
        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'painel', '--option' => 'permissions', '--no-interaction' => true]);
        $clerk = Role::findOrCreate('clerk', 'web')->givePermissionTo('ViewAny:Item');

        $this->actingAs(User::factory()->superAdmin()->create())->get('/painel/relatorios')
            ->assertSuccessful()->assertSee('Lucro e margem')->assertSee('Relatórios');
        $this->actingAs(User::factory()->create()->assignRole($clerk))->get('/painel/relatorios')->assertForbidden();
    }

    public function test_profit_by_item_and_running_daily_profit(): void
    {
        Sale::factory()->withLine($this->mug, 2, '50.00')->create(['sold_at' => '2026-12-02']); // profit 60
        Sale::factory()->withLine($this->candle, 3, '30.00')->create(['sold_at' => '2026-12-04']); // profit 60
        Sale::factory()->withLine($this->mug, 1, '30.00')->create(['sold_at' => '2026-12-04']); // profit 10

        $byItem = collect(ProfitReport::byItem(CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-31')))->keyBy('name');
        $this->assertSame(['units' => 3, 'revenue' => 13000, 'profit' => 7000], collect($byItem['Caneca'])->only('units', 'revenue', 'profit')->all());
        $this->assertSame(['units' => 3, 'revenue' => 9000, 'profit' => 6000], collect($byItem['Vela'])->only('units', 'revenue', 'profit')->all());

        $this->assertSame([0, 6000, 6000, 13000, 13000], ProfitReport::cumulativeDailyProfit(CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-05')));
    }

    public function test_month_figures_exclude_other_periods_and_switch_with_the_tabs(): void
    {
        Sale::factory()->withLine($this->mug, 2, '50.00')->create(['sold_at' => '2026-12-02', 'discount' => '5.00']);
        Sale::factory()->withLine($this->candle, 1, '30.00')->create(['sold_at' => '2026-11-15']);

        $page = $this->reports();
        $this->assertSame(['revenue' => 9500, 'cost' => 4000, 'profit' => 5500, 'sales' => 1, 'discounts' => 500], collect($page->instance()->totals())->only('revenue', 'cost', 'profit', 'sales', 'discounts')->all());
        $page->assertSee('Dezembro comparado a Novembro');

        $page->set('period', 'quarter');
        $this->assertSame(2, $page->instance()->totals()['sales']);
        $this->assertSame(['2026-10-01', '2026-12-20'], [$page->get('from'), $page->get('to')]);
    }

    public function test_custom_range_and_item_order(): void
    {
        Sale::factory()->withLine($this->mug, 1, '60.00')->create(['sold_at' => '2026-12-10']); // profit 40, margin 66.7%
        Sale::factory()->withLine($this->candle, 5, '12.00')->create(['sold_at' => '2026-12-11']); // profit 10, margin 16.7%

        $page = $this->reports()->set('from', '2026-12-10')->set('to', '2026-12-11')->assertSet('period', 'custom');
        $this->assertSame(['Caneca', 'Vela'], array_column($page->instance()->items(), 'name'));

        $page->set('sort', 'units');
        $this->assertSame(['Vela', 'Caneca'], array_column($page->instance()->items(), 'name'));

        $page->set('sort', 'bogus')->assertSet('sort', 'profit');
    }

    public function test_export_downloads_the_period_sales_as_csv(): void
    {
        Sale::factory()->withLine($this->mug, 1, '50.00')->create(['sold_at' => '2026-12-02']);

        $this->reports()->callAction('exportCsv')->assertFileDownloaded('vendas-2026-12-01-a-2026-12-20.csv');
    }

    private function reports(): Testable
    {
        Filament::setCurrentPanel(Filament::getPanel('painel'));

        return Livewire::actingAs(User::factory()->superAdmin()->create())->test(Reports::class);
    }
}
