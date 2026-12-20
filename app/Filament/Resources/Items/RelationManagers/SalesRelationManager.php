<?php

namespace App\Filament\Resources\Items\RelationManagers;

use App\Filament\Resources\Sales\SaleResource;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Money;
use App\ProfitReport;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SalesRelationManager extends RelationManager
{
    protected static string $relationship = 'saleItems';

    protected static ?string $title = 'Histórico de vendas';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('sale')->orderByDesc(
                Sale::select('sold_at')->whereColumn('sales.id', 'sale_items.sale_id'),
            ))
            ->columns([
                TextColumn::make('sale.sold_at')->label('Data da venda')->date('d/m/Y'),
                TextColumn::make('sale.customer_name')->label('Cliente'),
                TextColumn::make('quantity')->label('Quantidade')->numeric(),
                TextColumn::make('unit_value')->label('Preço unitário')->money('BRL'),
                TextColumn::make('discount_share')->label('Desconto rateado')->money('BRL'),
                TextColumn::make('total_value')->label('Total recebido')->money('BRL'),
                TextColumn::make('unit_cost')->label('Custo unitário')->money('BRL'),
                TextColumn::make('profit')->label('Lucro')
                    ->state(fn (SaleItem $record): string => Money::format(ProfitReport::forLine($record)['profit']))
                    ->color(fn (SaleItem $record): string => ProfitReport::forLine($record)['profit'] < 0 ? 'danger' : 'success'),
                TextColumn::make('margin')->label('Margem')
                    ->state(fn (SaleItem $record): string => number_format(ProfitReport::forLine($record)['margin'], 1, ',', '.').'%'),
            ])
            ->recordUrl(fn ($record): string => SaleResource::getUrl('edit', ['record' => $record->sale_id]));
    }
}
