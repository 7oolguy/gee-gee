<?php

namespace App\Filament\Resources\Items\RelationManagers;

use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\Purchase;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PurchasesRelationManager extends RelationManager
{
    protected static string $relationship = 'purchaseItems';

    protected static ?string $title = 'Compras';

    protected static ?string $modelLabel = 'compra';

    protected static ?string $pluralModelLabel = 'compras';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('purchase')->orderByDesc(
                Purchase::select('purchased_at')->whereColumn('purchases.id', 'purchase_items.purchase_id'),
            ))
            ->columns([
                TextColumn::make('purchase.purchased_at')->label('Data da Compra')->date('d/m/Y'),
                TextColumn::make('purchase.supplier')->label('Fornecedor')->weight('bold'),
                TextColumn::make('quantity')->label('Qtd.')->numeric()->badge()->color('info'),
                TextColumn::make('unit_value')->label('Preço Unitário')->money('BRL'),
                TextColumn::make('shipping_share')->label('Frete rateado')->money('BRL'),
                TextColumn::make('discount_share')->label('Desconto rateado')->money('BRL'),
                TextColumn::make('total_value')->label('Custo Total')->money('BRL')->weight('bold')->color('success'),
            ])
            ->recordUrl(fn ($record): string => PurchaseResource::getUrl('edit', ['record' => $record->purchase_id]));
    }
}
