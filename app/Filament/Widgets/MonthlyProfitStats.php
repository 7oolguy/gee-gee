<?php

namespace App\Filament\Widgets;

use App\Money;
use App\ProfitReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MonthlyProfitStats extends StatsOverviewWidget
{
    protected ?string $heading = 'Resultado do mês';

    /** @return array<int, Stat> */
    protected function getStats(): array
    {
        $report = ProfitReport::forPeriod(now()->startOfMonth(), now()->endOfMonth());

        return [
            Stat::make('Receita', Money::format($report['revenue'])),
            Stat::make('Custo', Money::format($report['cost'])),
            Stat::make('Lucro', Money::format($report['profit']))->color($report['profit'] < 0 ? 'danger' : 'success'),
            Stat::make('Margem', number_format($report['margin'], 1, ',', '.').'%'),
        ];
    }
}
