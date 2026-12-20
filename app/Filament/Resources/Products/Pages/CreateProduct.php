<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Item;
use Filament\Resources\Pages\CreateRecord;
use Livewire\Attributes\Url;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /** Item to start from, from the "Itens sem anúncio" shortcuts (?item=ID). */
    #[Url(as: 'item')]
    public ?string $prefillItem = null;

    /**
     * Preselects the item the way picking it in the form would (name, description, its average cost
     * as the starting point). Only an item that has no listing yet is taken; anything else is ignored,
     * and the form's unique rule still rejects a forged item on save.
     */
    protected function afterFill(): void
    {
        $item = filled($this->prefillItem)
            ? Item::query()->doesntHave('product')->find($this->prefillItem)
            : null;

        if (! $item) {
            return;
        }

        $this->form->fill([
            ...$this->form->getRawState(),
            'item_id' => $item->getKey(),
            'title' => $item->name,
            'description' => $item->description,
        ]);
    }
}
