<?php

namespace App\Filament\Resources\Items\Tables;

use App\Filament\Resources\Items\Actions\AdjustStockAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('primaryImage.path')
                    ->disk('public')
                    ->label('Imagem')
                    ->circular()
                    ->defaultImageUrl('https://ui-avatars.com/api/?name=Item&background=e2e8f0&color=64748b'),
                TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('quantity')
                    ->label('Estoque')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state === 0 => 'danger',
                        $state <= 5 => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('purchase_items_sum_quantity')
                    ->sum('purchaseItems', 'quantity')->label('Comprados')->numeric()->default(0)->sortable(),
                TextColumn::make('sale_items_sum_quantity')
                    ->sum('saleItems', 'quantity')->label('Vendidos')->numeric()->default(0)->sortable(),
                TextColumn::make('purchase_items_count')
                    ->counts('purchaseItems')
                    ->label('Nº de compras')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),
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
                TernaryFilter::make('is_active')
                    ->label('Status de Ativação')
                    ->placeholder('Todos os itens')
                    ->trueLabel('Apenas itens ativos')
                    ->falseLabel('Apenas itens inativos'),
                Filter::make('low_stock')
                    ->label('Estoque baixo (≤ 5)')
                    ->query(fn (Builder $query): Builder => $query->where('quantity', '<=', 5)),
                Filter::make('out_of_stock')
                    ->label('Sem estoque (0)')
                    ->query(fn (Builder $query): Builder => $query->where('quantity', '=', 0)),
            ])
            ->recordActions([
                AdjustStockAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
