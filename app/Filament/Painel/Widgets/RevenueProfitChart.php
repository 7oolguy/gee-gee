<?php

namespace App\Filament\Painel\Widgets;

use App\Models\Sale;
use App\ProfitReport;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/** "Faturamento e lucro" bars for the last six months, current month included, in reais. */
class RevenueProfitChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Faturamento e lucro';

    protected ?string $description = 'Últimos 6 meses';

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = ['md' => 2];

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Sale::class);
    }

    protected function getData(): array
    {
        $months = collect(range(5, 0))->map(fn (int $back) => now()->startOfMonth()->subMonthsNoOverflow($back));
        $figures = $months->map(fn ($month): array => ProfitReport::forPeriod($month, $month->copy()->endOfMonth()));

        return [
            'datasets' => [
                $this->dataset('Faturamento', $figures->map(fn (array $f): float => $f['revenue'] / 100)->all(), '#E7C6C2', '#DCB3AE'),
                $this->dataset('Lucro', $figures->map(fn (array $f): float => $f['profit'] / 100)->all(), '#593727', '#3B2318'),
            ],
            'labels' => $months->map(fn ($month): string => $month->translatedFormat('M'))->all(),
        ];
    }

    /**
     * Bars as on the canvas: rounded tops, no outline (Filament would otherwise draw a darkened
     * border), a darker shade on hover.
     *
     * @param  array<int, float>  $data
     * @return array<string, mixed>
     */
    private function dataset(string $label, array $data, string $color, string $hoverColor): array
    {
        return [
            'label' => $label,
            'data' => $data,
            'backgroundColor' => $color,
            'hoverBackgroundColor' => $hoverColor,
            'borderWidth' => 0,
            'borderColor' => 'transparent',
            'hoverBorderColor' => 'transparent',
            'borderRadius' => ['topLeft' => 6, 'topRight' => 6, 'bottomLeft' => 2, 'bottomRight' => 2],
            'borderSkipped' => false,
            'maxBarThickness' => 28,
        ];
    }

    /**
     * Values in reais (compact on the axis, full in the tooltip), brown tooltip, pill legend.
     * Filament turns Chart.js animation off by default; bars grow in unless the OS asks for
     * reduced motion, which Chart.js does not read by itself.
     */
    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                animation: {
                    duration: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 600,
                    easing: 'easeOutQuart',
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#F3E1D9' },
                        border: { display: false },
                        ticks: {
                            callback: (value) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL', notation: 'compact', maximumFractionDigits: 1 }).format(value),
                        },
                    },
                    x: { grid: { display: false } },
                },
                plugins: {
                    legend: {
                        labels: { usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 8, padding: 16 },
                    },
                    tooltip: {
                        backgroundColor: '#3B2318',
                        titleColor: '#FFF9F5',
                        bodyColor: '#FFF9F5',
                        borderColor: '#3B2318',
                        cornerRadius: 12,
                        padding: 10,
                        titleFont: { weight: '600' },
                        bodyFont: { weight: '600' },
                        callbacks: {
                            label: (context) => context.dataset.label + ': ' + new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(context.parsed.y),
                        },
                    },
                },
            }
        JS);
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
