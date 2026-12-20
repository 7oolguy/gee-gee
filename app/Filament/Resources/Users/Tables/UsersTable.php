<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('name')->columns([
            TextColumn::make('name')->label('Nome')->searchable()->sortable(),
            TextColumn::make('email')->label('E-mail')->searchable()->sortable(),
            TextColumn::make('roles.name')->label('Papéis')->badge()->placeholder('Sem acesso ao painel'),
            TextColumn::make('created_at')->label('Criado em')->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            SelectFilter::make('roles')->label('Papel')->relationship('roles', 'name')->preload(),
        ])->recordActions([
            EditAction::make()->visible(fn (User $record): bool => auth()->user()->canManage($record)),
            DeleteAction::make()->visible(fn (User $record): bool => auth()->user()->canManage($record) && ! $record->isCurrentUser()),
        ]);
    }
}
