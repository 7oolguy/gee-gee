<?php

namespace App\Filament\Painel\Widgets;

use App\Models\Item;
use App\Models\StockMovement;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** "Movimentações": the latest stock ledger rows across every item. */
class RecentMovements extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Item::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Movimentações')
            ->query(fn (): Builder => StockMovement::query()->with('item')->latest('occurred_at')->latest('id')->limit(5))
            ->columns([
                TextColumn::make('type')->label('Tipo')->badge(),
                TextColumn::make('item.name')
                    ->label('Item')
                    ->formatStateUsing(fn (StockMovement $record, string $state): string => sprintf('%+d %s', $record->quantity, $state))
                    ->description(fn (StockMovement $record): string => $record->reason ?: $record->occurred_at->diffForHumans()),
            ])
            ->emptyStateHeading('Nenhuma movimentação ainda')
            ->paginated(false);
    }
}
