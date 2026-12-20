<?php

namespace App\Filament\Resources\Purchases\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PurchasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('purchased_at', 'desc')
            ->columns([
                TextColumn::make('item.name')
                    ->label('Item')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('supplier')
                    ->label('Fornecedor / Loja')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('cnpj')
                    ->label('CNPJ')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('quantity')
                    ->label('Qtd.')
                    ->numeric()
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('unit_value')
                    ->label('Preço Unitário')
                    ->money('BRL')
                    ->sortable(),
                TextColumn::make('shipping_cost')
                    ->label('Frete')
                    ->money('BRL')
                    ->sortable(),
                TextColumn::make('discount')
                    ->label('Desconto')
                    ->money('BRL')
                    ->sortable(),
                TextColumn::make('total_value')
                    ->label('Custo Total')
                    ->money('BRL')
                    ->weight('bold')
                    ->color('success')
                    ->sortable(),
                TextColumn::make('purchased_at')
                    ->label('Data da Compra')
                    ->date()
                    ->sortable(),
                TextColumn::make('url')
                    ->label('Link')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->openUrlInNewTab()
                    ->limit(20)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Atualizado em')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('item_id')
                    ->label('Filtrar por Item')
                    ->relationship('item', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
