<?php

namespace App\Filament\Resources\Sales\Pages;

use App\Filament\Painel\Pages\NewSale;
use App\Filament\Resources\Sales\SaleResource;
use Carbon\CarbonInterface;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ListSales extends ListRecords
{
    protected static string $resource = SaleResource::class;

    protected function getHeaderActions(): array
    {
        $create = CreateAction::make();

        // /painel registers its own point of sale; /admin keeps the plain create form.
        if (Filament::getCurrentPanel()?->getId() === 'painel') {
            $create->label('Nova venda')->url(NewSale::getUrl());
        }

        return [$create];
    }

    /** Period tabs as on the design canvas: this month, last month, everything. */
    public function getTabs(): array
    {
        $thisMonth = now()->startOfMonth();
        $lastMonth = now()->startOfMonth()->subMonthNoOverflow();

        return [
            'this_month' => Tab::make(Str::ucfirst($thisMonth->translatedFormat('F')))
                ->modifyQueryUsing(fn (Builder $query): Builder => self::inMonth($query, $thisMonth)),
            'last_month' => Tab::make(Str::ucfirst($lastMonth->translatedFormat('F')))
                ->modifyQueryUsing(fn (Builder $query): Builder => self::inMonth($query, $lastMonth)),
            'all' => Tab::make('Todas'),
        ];
    }

    private static function inMonth(Builder $query, CarbonInterface $month): Builder
    {
        return $query->whereDate('sold_at', '>=', $month->toDateString())
            ->whereDate('sold_at', '<=', $month->copy()->endOfMonth()->toDateString());
    }
}
