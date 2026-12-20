<?php

namespace App\Filament\Resources\Items\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informações Gerais')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nome')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (string $operation, ?string $state, callable $set): void {
                                        if ($operation === 'create' && filled($state)) {
                                            $set('slug', Str::slug($state));
                                        }
                                    }),
                                TextInput::make('slug')
                                    ->label('Slug')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->helperText('Identificador de URL, gerado automaticamente a partir do nome do item.'),
                            ]),
                        Textarea::make('description')
                            ->label('Descrição')
                            ->rows(3)
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Ativo no estoque')
                            ->default(true),
                    ]),

                Section::make('Estoque')
                    ->schema([
                        Grid::make(1)
                            ->schema([
                                TextInput::make('quantity')
                                    ->label('Quantidade em Estoque')
                                    ->numeric()
                                    ->default(0)
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->visibleOn('edit')
                                    ->helperText('Somente leitura: compras e vendas movimentam o estoque automaticamente. Para corrigir (contagem física, perda), use a ação "Ajustar estoque". O histórico fica em Movimentações.'),
                                TextInput::make('initial_stock')
                                    ->label('Estoque inicial')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0)
                                    ->dehydrated(false)
                                    ->visibleOn('create')
                                    ->helperText('Registrado como movimentação de ajuste "Estoque inicial".'),
                            ]),
                    ]),

                Section::make('Imagens')
                    ->description('Envio de imagens do produto ou estoque')
                    ->collapsible()
                    ->schema([
                        Repeater::make('images')
                            ->label('Imagens')
                            ->relationship('images')
                            ->schema([
                                FileUpload::make('path')
                                    ->label('Arquivo de Imagem')
                                    ->image()
                                    ->disk('public')
                                    ->directory('items')
                                    ->imageEditor()
                                    ->required()
                                    ->columnSpan(2),
                                TextInput::make('alt_text')
                                    ->label('Texto Alternativo / Descrição')
                                    ->placeholder('Visualização do item, caixa, embalagem...'),
                                Toggle::make('is_primary')
                                    ->label('Principal')
                                    ->inline(false)
                                    ->default(false),
                            ])
                            ->columns(4)
                            ->defaultItems(0)
                            ->reorderable('sort_order')
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['alt_text'] ?? $state['name'] ?? null),
                    ]),
            ]);
    }
}
