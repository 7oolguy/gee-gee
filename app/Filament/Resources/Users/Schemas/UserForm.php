<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Conta')->columns(2)->schema([
                TextInput::make('name')->label('Nome')->required()->maxLength(255),
                TextInput::make('email')->label('E-mail')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                // Blank on edit keeps the current password; the model's `hashed` cast hashes it.
                TextInput::make('password')->label('Senha')->password()->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->rule(Password::default())
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Deixe em branco para manter a senha atual.' : null),
            ]),
            Section::make('Acesso ao painel')->schema([
                // Locked on your own account so you can't remove your own access by mistake.
                Select::make('roles')->label('Papéis')
                    ->relationship('roles', 'name', modifyQueryUsing: fn (Builder $query): Builder => auth()->user()->isSuperAdmin()
                        ? $query
                        : $query->where('name', '!=', config('filament-shield.super_admin.name')))
                    ->multiple()->preload()->searchable()
                    ->disabled(fn (?User $record): bool => $record?->isCurrentUser() ?? false)
                    ->helperText('Sem papel, o usuário não acessa o painel admin. super_admin tem acesso total.'),
            ]),
        ]);
    }
}
