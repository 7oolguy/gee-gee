<?php

namespace App\Filament\Resources\Items\Schemas;

use App\Models\Item;
use App\Money;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['lg' => 3])
            ->components([
                // On edit the form sits beside the "Em estoque agora" card; on create it takes the full width.
                Group::make([
                    self::generalSection(),
                    Section::make('Estoque')
                        ->visibleOn('create')
                        ->schema([
                            TextInput::make('initial_stock')
                                ->label('Estoque inicial')
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->default(0)
                                ->dehydrated(false)
                                ->helperText('Registrado como movimentação de ajuste "Estoque inicial".'),
                        ]),
                    self::imagesSection(),
                ])->columnSpan(fn (string $operation): array => ['lg' => $operation === 'edit' ? 2 : 3]),

                Group::make([
                    View::make('filament.items.stock-card')
                        ->viewData(fn (?Item $record): array => $record ? self::stockCardData($record) : []),
                ])
                    ->visibleOn('edit')
                    ->columnSpan(['lg' => 1]),
            ]);
    }

    /**
     * Figures for the "Em estoque agora" card. Stock value is quantity × average cost in cents, the
     * same basis as the dashboard's "Valor em estoque (custo)".
     *
     * @return array{quantity: int, averageCost: string, stockValue: string, isLow: bool}
     */
    public static function stockCardData(Item $record): array
    {
        $averageCost = Money::cents($record->average_cost);

        return [
            'quantity' => $record->quantity,
            'averageCost' => Money::format($averageCost),
            'stockValue' => Money::format($averageCost * $record->quantity),
            'isLow' => Item::query()->lowStock()->whereKey($record->getKey())->exists(),
        ];
    }

    private static function generalSection(): Section
    {
        return Section::make('Informações Gerais')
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
                    ->inline(false)
                    ->helperText('Itens inativos saem do alerta de estoque baixo. Compras e vendas continuam aceitando o item.')
                    ->default(true),
            ]);
    }

    private static function imagesSection(): Section
    {
        return Section::make('Imagens')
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
            ]);
    }
}
