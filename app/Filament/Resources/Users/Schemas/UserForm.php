<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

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
                // Cards (styled in the /painel theme) instead of a multi-select; several roles still allowed.
                // disabled() must come before relationship(): locked on your own account so you can't
                // remove your own access by mistake. Only super admins are offered super_admin, and
                // CheckboxList validates submitted ids against the offered options.
                CheckboxList::make('roles')->label('Papéis')
                    ->disabled(fn (?User $record): bool => $record?->isCurrentUser() ?? false)
                    ->relationship('roles', 'name', modifyQueryUsing: fn (Builder $query): Builder => $query
                        ->with('permissions')
                        ->when(! auth()->user()->isSuperAdmin(), fn (Builder $query): Builder => $query->where('name', '!=', config('filament-shield.super_admin.name'))))
                    ->getOptionLabelFromRecordUsing(fn (Role $record): string => self::roleLabel($record->name))
                    ->getOptionDescriptionFromRecordUsing(fn (Role $record): string => self::roleDescription($record))
                    ->columns(['md' => 2])
                    // Hook for the card styles in resources/css/filament/painel/forms/team.css only.
                    ->extraAttributes(['class' => 'gg-role-cards'])
                    ->helperText('Sem papel, a pessoa não acessa os painéis.'),
            ]),
        ]);
    }

    /** "super_admin" → "Super admin", as in the /painel sidebar card. */
    public static function roleLabel(string $name): string
    {
        return Str::ucfirst(str_replace('_', ' ', $name));
    }

    /**
     * What the role opens, read from its real Shield permissions ("ViewAny:Item" → the Items
     * resource's plural label), so the text never claims more than the role can do.
     */
    private static function roleDescription(Role $role): string
    {
        if ($role->name === config('filament-shield.super_admin.name')) {
            return 'Acesso total, inclusive equipe e permissões.';
        }

        $areas = $role->permissions
            ->map(fn (Permission $permission): ?string => Str::startsWith($permission->name, 'ViewAny:') ? Str::after($permission->name, 'ViewAny:') : null)
            ->filter()
            ->map(fn (string $model): string => self::areaLabel($model))
            ->unique()
            ->sort()
            ->values();

        return $areas->isEmpty() ? 'Ainda sem permissões de acesso.' : 'Pode ver: '.$areas->implode(', ').'.';
    }

    /** Plural label of the resource whose model has this basename ("Item" → "Itens"); the basename otherwise. */
    private static function areaLabel(string $model): string
    {
        /** @var class-string<\Filament\Resources\Resource>|null $resource */
        $resource = collect(Filament::getResources())->first(fn (string $resource): bool => class_basename($resource::getModel()) === $model);

        return $resource ? Str::ucfirst($resource::getPluralModelLabel()) : $model;
    }
}
