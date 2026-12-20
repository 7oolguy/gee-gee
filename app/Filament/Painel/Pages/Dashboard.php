<?php

namespace App\Filament\Painel\Pages;

use App\Filament\Resources\Purchases\PurchaseResource;
use App\Filament\Resources\Sales\SaleResource;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;

/**
 * "Painel" on the canvas: a greeting, the month's numbers, and shortcuts to the two things done
 * most often (register a purchase, register a sale). Widgets come from App\Filament\Painel\Widgets.
 */
class Dashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Painel';

    protected static ?string $title = 'Painel';

    public function getHeading(): string|Htmlable
    {
        $greeting = match (true) {
            now()->hour < 12 => 'Bom dia',
            now()->hour < 18 => 'Boa tarde',
            default => 'Boa noite',
        };

        return $greeting.', '.Str::before((string) auth()->user()?->name, ' ');
    }

    public function getSubheading(): ?string
    {
        return Str::ucfirst(now()->translatedFormat('l, j \d\e F'));
    }

    /** Chart and sales table take two thirds; the lists beside them take one. */
    public function getColumns(): int|array
    {
        return ['md' => 3];
    }

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('newPurchase')
                ->label('Compra')
                ->icon(Heroicon::Plus)
                ->outlined()
                ->url(fn (): string => PurchaseResource::getUrl('create'))
                ->visible(fn (): bool => PurchaseResource::canCreate()),
            Action::make('newSale')
                ->label('Nova venda')
                ->icon(Heroicon::Plus)
                ->url(fn (): string => SaleResource::getUrl('create'))
                ->visible(fn (): bool => SaleResource::canCreate()),
        ];
    }
}
