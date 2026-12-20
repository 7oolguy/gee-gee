<?php

namespace App\Filament\Painel\Widgets;

use App\Models\Item;
use App\Models\Sale;
use App\Money;
use App\ProfitReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * The four numbers at the top of the Painel: this month's revenue, profit and margin against the
 * whole previous month, plus what the stock on hand cost.
 */
class MonthOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Sale::class);
    }

    /** @return array<int, Stat> */
    protected function getStats(): array
    {
        $current = ProfitReport::forPeriod(now()->startOfMonth(), now()->endOfMonth());
        $previous = ProfitReport::forPeriod(now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth());
        $month = now()->translatedFormat('F');
        $previousMonth = now()->subMonthNoOverflow()->translatedFormat('F');

        $items = Item::query()->where('quantity', '>', 0)->get(['quantity', 'average_cost']);
        $stockValue = $items->sum(fn (Item $item): int => Money::cents($item->average_cost) * $item->quantity);
        $marginDelta = $current['margin'] - $previous['margin'];

        return [
            $this->trend(Stat::make("Faturamento em {$month}", Money::format($current['revenue'])), $current['revenue'], $previous['revenue'], $previousMonth),
            $this->trend(Stat::make("Lucro em {$month}", Money::format($current['profit'])), $current['profit'], $previous['profit'], $previousMonth),
            Stat::make('Margem média', $this->decimal($current['margin']).'%')
                ->description(($marginDelta >= 0 ? '▲ ' : '▼ ').$this->decimal(abs($marginDelta)).' p.p.')
                ->color($marginDelta >= 0 ? 'success' : 'danger'),
            Stat::make('Valor em estoque (custo)', Money::format($stockValue))
                ->description(number_format($items->sum('quantity'), 0, ',', '.').' peças · '.$items->count().' itens'),
        ];
    }

    /** "▲ 12% vs. novembro"; no percentage when last month was zero, since it would be meaningless. */
    private function trend(Stat $stat, int $current, int $previous, string $previousMonth): Stat
    {
        if ($previous <= 0) {
            return $stat->description("sem base em {$previousMonth}");
        }

        $change = ($current - $previous) * 100 / $previous;

        return $stat
            ->description(($change >= 0 ? '▲ ' : '▼ ').number_format(abs($change), 0, ',', '.')."% vs. {$previousMonth}")
            ->color($change >= 0 ? 'success' : 'danger');
    }

    private function decimal(float $value): string
    {
        return number_format($value, 1, ',', '.');
    }
}
