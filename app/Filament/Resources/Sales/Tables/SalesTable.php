<?php

namespace App\Filament\Resources\Sales\Tables;

use App\Models\Item;
use App\Models\Sale;
use App\Money;
use App\ProfitReport;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use WeakMap;

/**
 * Sales history with the design canvas columns: #, Cliente, Data, Itens, Total, Custo, Lucro, Margem.
 * Shared by /admin and /painel.
 */
class SalesTable
{
    /** Margin badge colours: at or above GOOD is green, at or above FAIR amber, below it red. */
    public const GOOD_MARGIN = 30;

    public const FAIR_MARGIN = 15;

    /** @var WeakMap<Sale, array{revenue: int, cost: int, profit: int, margin: float}>|null per-row figures, so each row computes them once */
    private static ?WeakMap $figures = null;

    public static function configure(Table $table): Table
    {
        return $table->defaultSort('sold_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('lines.item'))
            ->columns([
                TextColumn::make('id')->label('#')->formatStateUsing(fn (int $state): string => str_pad((string) $state, 3, '0', STR_PAD_LEFT))
                    ->color('gray')->sortable(),
                TextColumn::make('customer_name')->label('Cliente')->placeholder('Sem nome')->weight('semibold')->searchable(),
                TextColumn::make('sold_at')->label('Data')->date('d/m/Y')->color('gray')->sortable(),
                TextColumn::make('lines_sum_quantity')->sum('lines', 'quantity')->label('Itens')->numeric()->alignEnd(),
                TextColumn::make('total_value')->label('Total')->money('BRL')->alignEnd()->sortable(),
                TextColumn::make('cost')->label('Custo')->alignEnd()->color('gray')
                    ->state(fn (Sale $record): string => Money::format(self::figures($record)['cost'])),
                TextColumn::make('profit')->label('Lucro')->alignEnd()
                    ->state(fn (Sale $record): string => Money::format(self::figures($record)['profit']))
                    ->color(fn (Sale $record): string => self::figures($record)['profit'] < 0 ? 'danger' : 'success'),
                TextColumn::make('margin')->label('Margem')->badge()->alignEnd()
                    ->state(fn (Sale $record): float => self::figures($record)['margin'])
                    ->formatStateUsing(fn (float $state): string => number_format($state, 0, ',', '.').'%')
                    ->color(fn (float $state): string => self::marginColor($state)),
                // Hidden by default: keeps search by item name and the line details one toggle away.
                TextColumn::make('lines.item.name')->label('Peças')->listWithLineBreaks()->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('notes')->label('Observações')->limit(60)->toggleable(isToggledHiddenByDefault: true),
            ])->filters([
                SelectFilter::make('item_id')->label('Filtrar por Item')->searchable()
                    ->options(fn (): array => Item::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, string $itemId): Builder => $query->whereHas('lines', fn (Builder $lines): Builder => $lines->where('item_id', $itemId)),
                    )),
            ])->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    /** Badge colour for a margin in percent; shared by the history, the dashboard and the POS ticket. */
    public static function marginColor(float $margin): string
    {
        return match (true) {
            $margin >= self::GOOD_MARGIN => 'success',
            $margin >= self::FAIR_MARGIN => 'warning',
            default => 'danger',
        };
    }

    /** @return array{revenue: int, cost: int, profit: int, margin: float} */
    private static function figures(Sale $sale): array
    {
        self::$figures ??= new WeakMap;

        return self::$figures[$sale] ??= ProfitReport::forSale($sale);
    }
}
