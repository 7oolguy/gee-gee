<?php

namespace App\Filament\Resources\Purchases\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PurchaseForm
{
    public static function configure(Schema $schema, bool $includeItemSelect = true): Schema
    {
        $components = [];

        if ($includeItemSelect) {
            $components[] = Section::make('Seleção do Item')
                ->schema([
                    Select::make('item_id')
                        ->label('Item / Produto')
                        ->relationship('item', 'name')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->createOptionForm([
                            TextInput::make('name')
                                ->label('Nome do Item')
                                ->required()
                                ->maxLength(255)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                            TextInput::make('slug')
                                ->label('Slug')
                                ->required()
                                ->maxLength(255),
                            Textarea::make('description')
                                ->label('Descrição')
                                ->rows(2),
                        ]),
                ]);
        }

        $components[] = Section::make('Detalhes do Fornecedor e Compra')
            ->schema([
                Grid::make(2)
                    ->schema([
                        TextInput::make('supplier')
                            ->label('Fornecedor / Loja')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Ex.: Nome do Fornecedor, Amazon, Shopee'),
                        TextInput::make('cnpj')
                            ->label('CNPJ')
                            ->maxLength(20)
                            ->placeholder('00.000.000/0000-00'),
                        TextInput::make('url')
                            ->label('Link da Compra')
                            ->url()
                            ->maxLength(500)
                            ->placeholder('https://...'),
                        DatePicker::make('purchased_at')
                            ->label('Data da Compra')
                            ->default(now())
                            ->required(),
                    ]),
            ]);

        $components[] = Section::make('Valores e Quantidades')
            ->description('O total é calculado automaticamente: (Quantidade × Valor Unitário) + Frete - Desconto')
            ->schema([
                Grid::make(2)
                    ->schema([
                        TextInput::make('quantity')
                            ->label('Quantidade Comprada')
                            ->required()
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->default(1)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (callable $get, callable $set) => self::recalculateTotal($get, $set)),
                        TextInput::make('unit_value')
                            ->label('Valor Unitário de Compra')
                            ->required()
                            ->numeric()
                            ->prefix('R$')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (callable $get, callable $set) => self::recalculateTotal($get, $set)),
                        TextInput::make('shipping_cost')
                            ->label('Valor do Frete')
                            ->required()
                            ->numeric()
                            ->prefix('R$')
                            ->default(0.00)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (callable $get, callable $set) => self::recalculateTotal($get, $set)),
                        TextInput::make('discount')
                            ->label('Desconto')
                            ->required()
                            ->numeric()
                            ->prefix('R$')
                            ->default(0.00)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (callable $get, callable $set) => self::recalculateTotal($get, $set)),
                        TextInput::make('total_value')
                            ->label('Custo Total')
                            ->required()
                            ->numeric()
                            ->prefix('R$')
                            ->readOnly()
                            ->dehydrated()
                            ->columnSpanFull()
                            ->helperText('Total calculado: (Quantidade × Valor Unitário) + Frete - Desconto'),
                    ]),
            ]);

        $components[] = Section::make('Informações Adicionais')
            ->collapsible()
            ->schema([
                Textarea::make('notes')
                    ->label('Observações / Rastreamento')
                    ->rows(3)
                    ->placeholder('Código de rastreio, notas fiscais, status da entrega, etc.')
                    ->columnSpanFull(),
            ]);

        return $schema->components($components);
    }

    public static function recalculateTotal(callable $get, callable $set): void
    {
        $quantity = (float) ($get('quantity') ?? 1);
        $unitValue = (float) ($get('unit_value') ?? 0);
        $shipping = (float) ($get('shipping_cost') ?? 0);
        $discount = (float) ($get('discount') ?? 0);

        $total = max(0, ($quantity * $unitValue) + $shipping - $discount);
        $set('total_value', number_format($total, 2, '.', ''));
    }
}
