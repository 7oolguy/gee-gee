<?php

namespace App\Filament\Painel\Widgets;

use App\Filament\Resources\Sales\SaleResource;
use App\Models\Sale;
use App\Money;
use App\ProfitReport;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** "Últimas vendas" with each sale's profit and margin (ProfitReport::forSale). */
class LatestSales extends TableWidget
{
    /** Margin badge colours: at or above GOOD is green, at or above FAIR amber, below it red. */
    private const GOOD_MARGIN = 30;

    private const FAIR_MARGIN = 15;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['md' => 2];

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Sale::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Últimas vendas')
            ->query(fn (): Builder => Sale::query()->with('lines')->latest('sold_at')->latest('id')->limit(5))
            ->columns([
                TextColumn::make('customer_name')
                    ->label('Cliente')
                    ->weight('semibold')
                    ->placeholder('Sem nome')
                    ->description(fn (Sale $record): string => $this->linesSummary($record)),
                TextColumn::make('sold_at')->label('Data')->date('d/m/Y')->color('gray'),
                TextColumn::make('total_value')->label('Total')->formatStateUsing(fn (string $state): string => Money::format(Money::cents($state)))->alignEnd(),
                TextColumn::make('profit')
                    ->label('Lucro')
                    ->state(fn (Sale $record): int => ProfitReport::forSale($record)['profit'])
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->color(fn (int $state): string => $state < 0 ? 'danger' : 'success')
                    ->alignEnd(),
                TextColumn::make('margin')
                    ->label('Margem')
                    ->state(fn (Sale $record): float => ProfitReport::forSale($record)['margin'])
                    ->formatStateUsing(fn (float $state): string => number_format($state, 0, ',', '.').'%')
                    ->badge()
                    ->color(fn (float $state): string => match (true) {
                        $state >= self::GOOD_MARGIN => 'success',
                        $state >= self::FAIR_MARGIN => 'warning',
                        default => 'danger',
                    })
                    ->alignEnd(),
            ])
            ->recordUrl(fn (Sale $record): string => SaleResource::getUrl('edit', ['record' => $record]))
            ->headerActions([
                Action::make('allSales')->label('Ver todas')->link()->url(fn (): string => SaleResource::getUrl()),
            ])
            ->emptyStateHeading('Nenhuma venda ainda')
            ->paginated(false);
    }

    /** "3 itens · desconto R$ 10,00" under the customer name. */
    private function linesSummary(Sale $sale): string
    {
        $units = $sale->lines->sum('quantity');
        $summary = $units.' '.($units === 1 ? 'item' : 'itens');
        $discount = Money::cents($sale->discount);

        return $discount > 0 ? $summary.' · desconto '.Money::format($discount) : $summary;
    }
}
