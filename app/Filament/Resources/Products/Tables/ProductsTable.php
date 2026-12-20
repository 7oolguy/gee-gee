<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Listings as cards, as on the design canvas: cover photo, stock, the "No catálogo" switch and
 * price / profit per unit / margin from Product::pricing(), with the next thing to do as the action.
 */
class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['item', 'images']))
            ->contentGrid(['md' => 2, 'xl' => 3])
            ->searchable(['item.name'])
            ->recordClasses(fn (Product $record): array => [
                // Arbitrary variants so the card body and action get side padding in both panels' themes.
                'gg-listing [&_.gg-listing-body]:px-4 [&_.fi-ta-actions]:px-4',
                'gg-listing-paused' => ! $record->is_active,
                'gg-listing-below-target' => $record->isBelowTargetMargin(),
            ])
            ->columns([
                Stack::make([
                    ViewColumn::make('cover')->view('filament.products.listing-cover'),
                    Stack::make([
                        Split::make([
                            Stack::make([
                                TextColumn::make('title')->label('Anúncio')->searchable()->sortable()->weight(FontWeight::SemiBold),
                                TextColumn::make('stock')
                                    ->state(fn (Product $record): string => self::stockLabel($record))
                                    ->color('gray')
                                    ->size('sm'),
                            ])->space(1),
                            ToggleColumn::make('is_active')
                                ->label('No catálogo')
                                ->tooltip('No catálogo')
                                ->disabled(fn (Product $record): bool => ! (auth()->user()?->can('update', $record) ?? false))
                                ->grow(false),
                        ])->extraAttributes(['class' => 'gg-listing-head']),
                        ViewColumn::make('metrics')->view('filament.products.listing-metrics'),
                    ])->space(3)->extraAttributes(['class' => 'gg-listing-body']),
                ]),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Disponível no catálogo')])
            ->recordActions([
                Action::make('nextStep')
                    ->label(fn (Product $record): string => self::nextStep($record)['label'])
                    ->color(fn (Product $record): string => self::nextStep($record)['color'])
                    ->url(fn (Product $record): string => self::nextStep($record)['url'])
                    ->button()
                    ->size('sm')
                    ->extraAttributes(['class' => 'gg-listing-action']),
            ]);
    }

    private static function stockLabel(Product $product): string
    {
        $quantity = (int) $product->item?->quantity;

        if ($quantity > 0) {
            return "{$quantity} em estoque";
        }

        return $product->is_active ? 'sem estoque' : 'sem estoque · pausado';
    }

    /**
     * Out of stock → restock first; below target → review the price; otherwise a soft "adjust".
     *
     * @return array{label: string, color: string, url: string}
     */
    private static function nextStep(Product $product): array
    {
        if ((int) $product->item?->quantity === 0) {
            return ['label' => 'Repor estoque', 'color' => 'gray', 'url' => PurchaseResource::getUrl('create')];
        }

        $editUrl = ProductResource::getUrl('edit', ['record' => $product]);

        return $product->isBelowTargetMargin()
            ? ['label' => 'Revisar preço', 'color' => 'primary', 'url' => $editUrl]
            : ['label' => 'Ajustar preço', 'color' => 'gray', 'url' => $editUrl];
    }
}
