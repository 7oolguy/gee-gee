<?php

namespace App\Filament\Resources\Purchases\Schemas;

use App\Models\Item;
use App\Money;
use App\OrderAllocation;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PurchaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detalhes do Fornecedor e Compra')->schema([
                Grid::make(2)->schema([
                    TextInput::make('supplier')->label('Fornecedor / Loja')->required()->maxLength(255)
                        ->placeholder('Ex.: Nome do Fornecedor, Amazon, Shopee'),
                    TextInput::make('cnpj')->label('CNPJ')->maxLength(20)->placeholder('00.000.000/0000-00'),
                    TextInput::make('url')->label('Link da Compra')->url()->maxLength(500)->placeholder('https://...'),
                    DatePicker::make('purchased_at')->label('Data da Compra')->default(now())->required(),
                ]),
            ]),
            Section::make('Itens da compra')
                ->description('Adicione um ou mais itens. O frete e o desconto abaixo são rateados entre eles proporcionalmente ao valor de cada um.')
                ->schema([
                    Repeater::make('lines')->label('Itens')->live()->minItems(1)->addActionLabel('Adicionar item')->columns(3)->schema([
                        Hidden::make('id'),
                        Select::make('item_id')->label('Item / Produto')->required()->searchable()
                            ->options(fn (): array => Item::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->createOptionForm([
                                TextInput::make('name')->label('Nome do Item')->required()->maxLength(255)
                                    ->live(onBlur: true)->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                                TextInput::make('slug')->label('Slug')->required()->maxLength(255),
                                Textarea::make('description')->label('Descrição')->rows(2),
                            ])
                            ->createOptionUsing(fn (array $data): int => Item::create($data)->getKey()),
                        TextInput::make('quantity')->label('Quantidade Comprada')->required()->numeric()->integer()->minValue(1)->default(1)->live(onBlur: true),
                        TextInput::make('unit_value')->label('Valor Unitário de Compra')->required()->numeric()->minValue(0)->prefix('R$')->live(onBlur: true),
                    ]),
                ]),
            Section::make('Frete, desconto e total')->schema([
                Grid::make(2)->schema([
                    TextInput::make('shipping_cost')->label('Valor do Frete')->required()->numeric()->minValue(0)->prefix('R$')->default('0.00')->live(onBlur: true),
                    TextInput::make('discount')->label('Desconto')->required()->numeric()->minValue(0)->prefix('R$')->default('0.00')->live(onBlur: true),
                ]),
                Text::make(fn (Get $get): string => 'Custo Total (itens + frete − desconto): '.self::total($get))
                    ->weight('bold'),
            ]),
            Section::make('Informações Adicionais')->collapsible()->schema([
                Textarea::make('notes')->label('Observações / Rastreamento')->rows(3)->columnSpanFull()
                    ->placeholder('Código de rastreio, notas fiscais, status da entrega, etc.'),
            ]),
        ]);
    }

    private static function total(Get $get): string
    {
        try {
            return Money::format(OrderAllocation::total($get('lines') ?? [], $get('shipping_cost'), $get('discount')));
        } catch (InvalidArgumentException) {
            return '—';
        }
    }
}
