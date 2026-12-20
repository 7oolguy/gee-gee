<?php

namespace App\Filament\Resources\Sells\Tables;

use App\Models\Sells;
use App\Money;
use App\ProfitReport;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SellsTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('sold_at', 'desc')->columns([
            TextColumn::make('item.name')->label('Item')->searchable()->sortable(),
            TextColumn::make('quantity')->label('Quantidade')->numeric()->sortable(),
            TextColumn::make('unit_value')->label('Preço unitário')->money('BRL')->sortable(),
            TextColumn::make('shipping_cost')->label('Frete cobrado')->money('BRL'),
            TextColumn::make('discount')->label('Desconto')->money('BRL'),
            TextColumn::make('total_value')->label('Total recebido')->money('BRL')->sortable(),
            TextColumn::make('unit_cost')->label('Custo unitário')->money('BRL')->sortable(),
            TextColumn::make('cost')->label('Custo total')
                ->state(fn (Sells $record): string => Money::format(ProfitReport::forSale($record)['cost'])),
            TextColumn::make('profit')->label('Lucro')
                ->state(fn (Sells $record): string => Money::format(ProfitReport::forSale($record)['profit']))
                ->color(fn (Sells $record): string => ProfitReport::forSale($record)['profit'] < 0 ? 'danger' : 'success'),
            TextColumn::make('margin')->label('Margem')
                ->state(fn (Sells $record): string => number_format(ProfitReport::forSale($record)['margin'], 1, ',', '.').'%'),
            TextColumn::make('sold_at')->label('Data da venda')->date('d/m/Y')->sortable(),
            TextColumn::make('customer_name')->label('Cliente')->searchable(),
            TextColumn::make('notes')->label('Observações')->limit(60)->toggleable(isToggledHiddenByDefault: true),
        ])->recordActions([EditAction::make()]);
    }
}
