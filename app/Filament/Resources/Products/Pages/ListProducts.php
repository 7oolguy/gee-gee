<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Items\ItemResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Item;
use App\Models\Product;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    /** Chips shown under "Itens sem anúncio" before collapsing into a "Ver os N itens" link. */
    private const UNLISTED_ITEMS_SHOWN = 8;

    public function getSubheading(): ?string
    {
        return 'Cada anúncio liga um item do estoque ao preço que vai para a vitrine. A margem é calculada com o custo médio atual.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo anúncio'),
        ];
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $belowTarget = self::belowTargetIds();

        return [
            'all' => Tab::make('Todos')->badge(Product::query()->count()),
            'active' => Tab::make('No catálogo')
                ->badge(Product::query()->where('is_active', true)->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', true)),
            'paused' => Tab::make('Pausados')
                ->badge(Product::query()->where('is_active', false)->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('is_active', false)),
            'below_target' => Tab::make('Margem abaixo da meta')
                ->badge(count($belowTarget))
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereKey($belowTarget)),
        ];
    }

    /**
     * Items in stock that still have no listing, with a shortcut that opens the create form for each.
     */
    public function getFooter(): ?View
    {
        if (! ProductResource::canCreate()) {
            return null;
        }

        $unlisted = Item::query()->doesntHave('product')->orderBy('name');

        return view('filament.products.unlisted-items', [
            'items' => (clone $unlisted)->limit(self::UNLISTED_ITEMS_SHOWN)->get(['id', 'name']),
            'total' => $unlisted->count(),
            'itemsUrl' => ItemResource::getUrl(),
        ]);
    }

    /**
     * Margins come from Product::pricing() in PHP (average cost × the listing's own costs), so the
     * tab filters by id; the catalogue is small enough to price in one pass.
     *
     * @return list<int>
     */
    private static function belowTargetIds(): array
    {
        return Product::query()->with('item')->get()
            ->filter(fn (Product $product): bool => $product->isBelowTargetMargin())
            ->modelKeys();
    }
}
