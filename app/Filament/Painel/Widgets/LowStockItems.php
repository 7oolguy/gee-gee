<?php

namespace App\Filament\Painel\Widgets;

use App\Filament\Resources\Items\ItemResource;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\Item;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** "Estoque baixo": active items at or below Item::LOW_STOCK_THRESHOLD, with how fast they sold. */
class LowStockItems extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Item::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Estoque baixo')
            ->query(fn (): Builder => Item::query()->lowStock()->withSum(
                ['saleItems as sold_last_30_days' => fn (Builder $query) => $query->whereHas('sale', fn (Builder $sale) => $sale->whereDate('sold_at', '>=', now()->subDays(30)->toDateString()))],
                'quantity',
            )->limit(5))
            ->columns([
                TextColumn::make('name')
                    ->label('Item')
                    ->weight('semibold')
                    ->description(fn (Item $record): string => 'Vendeu '.(int) $record->sold_last_30_days.' nos últimos 30 dias'),
                TextColumn::make('quantity')
                    ->label('Estoque')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => "{$state} un.")
                    ->color(fn (int $state): string => $state <= 1 ? 'danger' : 'warning')
                    ->alignEnd(),
            ])
            ->recordUrl(fn (Item $record): string => ItemResource::getUrl('edit', ['record' => $record]))
            ->headerActions([
                Action::make('allStock')->label('Ver estoque')->link()->url(fn (): string => ItemResource::getUrl()),
                Action::make('restock')
                    ->label('Registrar reposição')
                    ->color('gray')
                    ->size('sm')
                    ->url(fn (): string => PurchaseResource::getUrl('create'))
                    ->visible(fn (): bool => PurchaseResource::canCreate()),
            ])
            ->emptyStateHeading('Nada acabando')
            ->emptyStateDescription('Nenhum item ativo com '.Item::LOW_STOCK_THRESHOLD.' unidades ou menos.')
            ->paginated(false);
    }
}
