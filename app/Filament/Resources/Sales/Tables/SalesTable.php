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

class SalesTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('sold_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('lines.item'))
            ->columns([
                TextColumn::make('lines.item.name')->label('Itens')->listWithLineBreaks()->searchable(),
                TextColumn::make('lines_sum_quantity')->sum('lines', 'quantity')->label('Quantidade')->numeric(),
                TextColumn::make('shipping_cost')->label('Frete cobrado')->money('BRL'),
                TextColumn::make('discount')->label('Desconto')->money('BRL'),
                TextColumn::make('total_value')->label('Total recebido')->money('BRL')->sortable(),
                TextColumn::make('cost')->label('Custo total')
                    ->state(fn (Sale $record): string => Money::format(ProfitReport::forSale($record)['cost'])),
                TextColumn::make('profit')->label('Lucro')
                    ->state(fn (Sale $record): string => Money::format(ProfitReport::forSale($record)['profit']))
                    ->color(fn (Sale $record): string => ProfitReport::forSale($record)['profit'] < 0 ? 'danger' : 'success'),
                TextColumn::make('margin')->label('Margem')
                    ->state(fn (Sale $record): string => number_format(ProfitReport::forSale($record)['margin'], 1, ',', '.').'%'),
                TextColumn::make('sold_at')->label('Data da venda')->date('d/m/Y')->sortable(),
                TextColumn::make('customer_name')->label('Cliente')->searchable(),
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
}
