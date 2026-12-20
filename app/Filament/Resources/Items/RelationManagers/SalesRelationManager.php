<?php

namespace App\Filament\Resources\Items\RelationManagers;

use App\Filament\Resources\Sells\SellsResource;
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
            TextColumn::make('customer_name')->label('Cliente'),
        ])->recordUrl(fn ($record): string => SellsResource::getUrl('edit', ['record' => $record]));
    }
}
