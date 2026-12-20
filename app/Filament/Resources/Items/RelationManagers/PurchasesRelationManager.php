<?php

namespace App\Filament\Resources\Items\RelationManagers;

use App\Filament\Resources\Purchases\Schemas\PurchaseForm;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PurchasesRelationManager extends RelationManager
{
    protected static string $relationship = 'purchases';

    protected static ?string $title = 'Compras';

    protected static ?string $modelLabel = 'compra';

    protected static ?string $pluralModelLabel = 'compras';

    public function form(Schema $schema): Schema
    {
        return PurchaseForm::configure($schema, includeItemSelect: false);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('supplier')
            ->defaultSort('purchased_at', 'desc')
            ->columns([
                TextColumn::make('supplier')
                    ->label('Fornecedor')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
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
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
