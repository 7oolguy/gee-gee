<?php

namespace App\Filament\Resources\Items\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Read-only stock ledger of the item. */
class StockMovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    protected static ?string $title = 'Movimentações de estoque';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('occurred_at')->label('Data')->dateTime('d/m/Y H:i'),
            TextColumn::make('type')->label('Tipo')->badge(),
            TextColumn::make('quantity')->label('Quantidade')
                ->formatStateUsing(fn (int $state): string => ($state > 0 ? '+' : '').$state)
                ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger'),
            TextColumn::make('source')->label('Origem')->state(fn ($record): ?string => $record->getSourceLabel())->placeholder('Manual'),
            TextColumn::make('reason')->label('Motivo')->wrap()->placeholder('-'),
        ])->paginated([10, 25, 50]);
    }
}
