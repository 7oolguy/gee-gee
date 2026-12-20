<?php

namespace App\Filament\Painel\Pages;

use App\Filament\Resources\Sales\Tables\SalesTable;
use App\Models\Sale;
use App\Money;
use App\ProfitReport;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * "Relatórios" on the design canvas (/painel only): profit and margin for a period, the running
 * profit against the previous period, where each R$ 1 goes, and the items that made the most profit.
 *
 * Profit has the meaning used everywhere else (ProfitReport): what the sales received minus the
 * pieces' average cost stored on each sale line. Packaging and fees are not recorded on sales, so
 * the canvas "Despesas" card shows the discounts given instead.
 */
class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Relatórios';

    protected static ?string $title = 'Lucro e margem';

    protected static ?string $slug = 'relatorios';

    protected string $view = 'filament.painel.pages.reports';

    /** week, month, quarter, year or custom (uses $from/$to). */
    public string $period = 'month';

    public ?string $from = null;

    public ?string $to = null;

    /** Items table order: profit, margin or units. */
    public string $sort = 'profit';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Sale::class);
    }

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
    }

    public function getHeading(): string|Htmlable
    {
        return 'Lucro e margem';
    }

    /** @return array<string, string> */
    public function periods(): array
    {
        return ['week' => 'Semana', 'month' => 'Mês', 'quarter' => 'Trimestre', 'year' => 'Ano'];
    }

    public function updatedPeriod(): void
    {
        if ($this->period !== 'custom' && ! array_key_exists($this->period, $this->periods())) {
            $this->period = 'month';
        }

        if ($this->period !== 'custom') {
            [$from, $to] = $this->range();
            $this->from = $from->toDateString();
            $this->to = $to->toDateString();
        }
    }

    /** Typing a date switches to a custom range. */
    public function updatedFrom(): void
    {
        $this->period = 'custom';
    }

    public function updatedTo(): void
    {
        $this->period = 'custom';
    }

    public function updatedSort(): void
    {
        if (! in_array($this->sort, ['profit', 'margin', 'units'], true)) {
            $this->sort = 'profit';
        }
    }

    /**
     * The selected range (to date for the preset periods) and the one before it to compare with:
     * the whole previous week/month/quarter/year, or the same number of days for a custom range.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: CarbonImmutable, 3: CarbonImmutable}
     */
    public function range(): array
    {
        $today = CarbonImmutable::today();

        if ($this->period === 'custom') {
            $from = $this->date($this->from) ?? $today->startOfMonth();
            $to = $this->date($this->to) ?? $today;
            [$from, $to] = $from->greaterThan($to) ? [$to, $from] : [$from, $to];
            $days = (int) $from->diffInDays($to);

            return [$from, $to, $from->subDays($days + 1), $from->subDay()];
        }

        $unit = $this->period;
        $from = $today->startOf($unit);
        $previousFrom = $from->sub(1, $unit)->startOf($unit);

        return [$from, $today, $previousFrom, $previousFrom->endOf($unit)->startOfDay()];
    }

    /** @return array{revenue: int, cost: int, profit: int, margin: float, sales: int, average: int, discounts: int, shipping: int} */
    public function totals(): array
    {
        [$from, $to] = $this->range();
        $sales = ProfitReport::salesBetween($from, $to);
        $figures = ProfitReport::forPeriod($from, $to);

        return $figures + [
            'sales' => $sales->count(),
            'average' => $sales->isEmpty() ? 0 : intdiv($figures['revenue'], $sales->count()),
            'discounts' => $sales->sum(fn (Sale $sale): int => Money::cents($sale->discount)),
            'shipping' => $sales->sum(fn (Sale $sale): int => Money::cents($sale->shipping_cost)),
        ];
    }

    /**
     * Running profit of the period and of the previous one, as SVG polyline points in a 600×240
     * box sharing one scale, plus the axis labels.
     *
     * @return array{current: string, previous: string, last: ?array{x: float, y: float}, max: int, days: int, todayIndex: int, previousLabel: string, currentLabel: string}
     */
    public function chart(): array
    {
        [$from, $to, $previousFrom, $previousTo] = $this->range();
        $current = ProfitReport::cumulativeDailyProfit($from, $to);
        $previous = ProfitReport::cumulativeDailyProfit($previousFrom, $previousTo);

        // A preset period is drawn over its whole length (e.g. 31 days), so "today" sits part-way.
        $periodEnd = $this->period === 'custom' ? $to : $from->endOf($this->period)->startOfDay();
        $days = max(1, (int) $from->diffInDays($periodEnd), count($previous) - 1);
        $max = max(1, ...array_values($current), ...array_values($previous));
        $min = min(0, ...array_values($current), ...array_values($previous));
        $point = fn (int $day, int $value): array => [
            'x' => round($day * 600 / $days, 1),
            'y' => round(240 - (($value - $min) * 236 / ($max - $min)), 1),
        ];
        $points = fn (array $series): string => collect($series)->map(fn (int $value, int $day): string => implode(',', $point($day, $value)))->implode(' ');
        $lastDay = array_key_last($current);

        return [
            'current' => $points($current),
            'previous' => $points($previous),
            'last' => $lastDay === null ? null : $point($lastDay, $current[$lastDay]),
            'max' => $max,
            'days' => $days,
            'todayIndex' => (int) $lastDay,
            'currentLabel' => $this->label($from, $to),
            'previousLabel' => $this->label($previousFrom, $previousTo),
        ];
    }

    /** @return list<array{item_id: int, name: string, units: int, revenue: int, cost: int, profit: int, margin: float, share: float, bar: float}> */
    public function items(): array
    {
        [$from, $to] = $this->range();
        $items = collect(ProfitReport::byItem($from, $to));
        $totalProfit = max(1, $items->sum(fn (array $item): int => max(0, $item['profit'])));

        $topProfit = max(1, (int) $items->max('profit'));

        // share: of the period's profit; bar: relative to the best item, so the top one fills its row.
        return $items
            ->map(fn (array $item): array => $item + [
                'share' => round(max(0, $item['profit']) * 100 / $totalProfit, 1),
                'bar' => round(max(0, $item['profit']) * 100 / $topProfit, 1),
            ])
            ->sortByDesc(fn (array $item): float|int => $item[$this->sort])
            ->take(10)->values()->all();
    }

    public function marginColor(float $margin): string
    {
        return SalesTable::marginColor($margin);
    }

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Exportar CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn (): StreamedResponse => $this->exportCsv()),
        ];
    }

    /** One row per sale in the range, with the same figures as the history. */
    public function exportCsv(): StreamedResponse
    {
        [$from, $to] = $this->range();
        $sales = ProfitReport::salesBetween($from, $to);
        $decimal = fn (int $cents): string => str_replace('.', ',', Money::decimal($cents));

        return response()->streamDownload(function () use ($sales, $decimal): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel opens accents correctly
            fputcsv($out, ['Venda', 'Data', 'Cliente', 'Peças', 'Total', 'Custo', 'Lucro', 'Margem (%)'], ';');
            foreach ($sales as $sale) {
                $figures = ProfitReport::forSale($sale);
                fputcsv($out, [
                    $sale->id, $sale->sold_at->format('d/m/Y'), $sale->customer_name, $sale->lines->sum('quantity'),
                    $decimal($figures['revenue']), $decimal($figures['cost']), $decimal($figures['profit']),
                    number_format($figures['margin'], 2, ',', ''),
                ], ';');
            }
            fclose($out);
        }, 'vendas-'.$from->toDateString().'-a-'.$to->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function label(CarbonImmutable $from, CarbonImmutable $to): string
    {
        return match ($this->period) {
            'month' => Str::ucfirst($from->translatedFormat('F')),
            'year' => $from->format('Y'),
            default => $from->format('d/m').' – '.$to->format('d/m'),
        };
    }

    private function date(?string $value): ?CarbonImmutable
    {
        try {
            return filled($value) ? CarbonImmutable::parse($value)->startOfDay() : null;
        } catch (Throwable) {
            return null;
        }
    }
}
