<?php

namespace App\Filament\Resources\Purchases\Tables;

use App\Models\Item;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PurchasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('purchased_at', 'desc')
            ->columns([
                TextColumn::make('lines.item.name')
                    ->label('Itens')
                    ->listWithLineBreaks()
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('supplier')
                    ->label('Fornecedor / Loja')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('cnpj')
                    ->label('CNPJ')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('lines_sum_quantity')
                    ->sum('lines', 'quantity')
                    ->label('Qtd.')
                    ->numeric()
                    ->badge()
                    ->color('info'),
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
                    ->options(fn (): array => Item::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, string $itemId): Builder => $query->whereHas('lines', fn (Builder $lines): Builder => $lines->where('item_id', $itemId)),
                    ))
                    ->searchable(),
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
