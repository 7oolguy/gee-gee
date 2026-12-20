<?php

namespace App\Filament\Resources\Items\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    protected static ?string $title = 'Imagens';

    protected static ?string $modelLabel = 'imagem';

    protected static ?string $pluralModelLabel = 'imagens';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('path')
                    ->label('Arquivo de Imagem')
                    ->image()
                    ->disk('public')
                    ->directory('items')
                    ->imageEditor()
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('name')
                    ->label('Nome do Arquivo / Exibição')
                    ->placeholder('Deixe em branco para usar o nome original do arquivo'),
                TextInput::make('alt_text')
                    ->label('Texto Alternativo')
                    ->placeholder('Descrição da imagem'),
                Toggle::make('is_primary')
                    ->label('Imagem Principal do Item')
                    ->default(false),
                TextInput::make('sort_order')
                    ->label('Ordem de Exibição')
                    ->numeric()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('path')
                    ->disk('public')
                    ->label('Prévia')
                    ->square()
                    ->size(50),
                TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ext')
                    ->label('Tipo')
                    ->badge()
                    ->searchable(),
                TextColumn::make('size')
                    ->label('Tamanho')
                    ->formatStateUsing(fn (?int $state): ?string => $state ? number_format($state / 1024, 1).' KB' : '-')
                    ->sortable(),
                TextColumn::make('alt_text')
                    ->label('Texto Alternativo')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_primary')
                    ->label('Principal')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('Ordem')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Criado em')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
