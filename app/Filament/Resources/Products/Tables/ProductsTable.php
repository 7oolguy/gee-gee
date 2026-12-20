<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('images.path')->label('Fotos')->disk('public')->stacked()->limit(3),
                TextColumn::make('title')->label('Anúncio')->searchable()->sortable()->weight('bold'),
                TextColumn::make('item.name')->label('Item no inventário')->searchable()->sortable(),
                TextColumn::make('sale_price')->label('Preço anunciado')->money('BRL')->sortable(),
                TextColumn::make('item.quantity')->label('Disponível no estoque')->numeric()->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger')->sortable(),
                IconColumn::make('is_active')->label('No catálogo')->boolean(),
                TextColumn::make('updated_at')->label('Atualizado em')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Disponível no catálogo')])
            ->recordActions([EditAction::make()->label('Editar / simular')]);
    }
}
