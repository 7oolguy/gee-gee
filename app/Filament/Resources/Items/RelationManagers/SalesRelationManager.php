<?php

namespace App\Filament\Resources\Items\RelationManagers;

use App\Filament\Resources\Sells\SellsResource;
use App\Models\Sells;
use App\Money;
use App\ProfitReport;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SalesRelationManager extends RelationManager
{
    protected static string $relationship = 'sales';

    protected static ?string $title = 'Histórico de vendas';

    public function table(Table $table): Table
    {
        return $table->defaultSort('sold_at', 'desc')->columns([
            TextColumn::make('sold_at')->label('Data da venda')->date('d/m/Y'),
            TextColumn::make('quantity')->label('Quantidade')->numeric(),
            TextColumn::make('unit_value')->label('Preço unitário')->money('BRL'),
            TextColumn::make('discount')->label('Desconto')->money('BRL'),
            TextColumn::make('total_value')->label('Total recebido')->money('BRL'),
            TextColumn::make('unit_cost')->label('Custo unitário')->money('BRL'),
            TextColumn::make('profit')->label('Lucro')
                ->state(fn (Sells $record): string => Money::format(ProfitReport::forSale($record)['profit']))
                ->color(fn (Sells $record): string => ProfitReport::forSale($record)['profit'] < 0 ? 'danger' : 'success'),
            TextColumn::make('margin')->label('Margem')
                ->state(fn (Sells $record): string => number_format(ProfitReport::forSale($record)['margin'], 1, ',', '.').'%'),
            TextColumn::make('customer_name')->label('Cliente'),
        ])->recordUrl(fn ($record): string => SellsResource::getUrl('edit', ['record' => $record]));
    }
}
