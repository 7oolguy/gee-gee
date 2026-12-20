<?php

namespace App\Filament\Resources\Sales\Schemas;

use App\Models\Item;
use App\Money;
use App\OrderAllocation;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use InvalidArgumentException;

class SaleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Registrar uma venda')
                ->description('Uma venda pode ter vários itens. A Loja é o catálogo; aqui fica o histórico de vendas realizadas.')
                ->columns(2)->columnSpanFull()->schema([
                    DatePicker::make('sold_at')->label('Data da venda')->default(now())->required(),
                    TextInput::make('customer_name')->label('Nome do cliente')->maxLength(255),
                ]),
            Section::make('Itens vendidos')
                ->description('O estoque é reduzido ao salvar e devolvido se a venda for excluída. O frete e o desconto são rateados entre os itens proporcionalmente ao valor de cada um.')
                ->columnSpanFull()->schema([
                    Repeater::make('lines')->label('Itens')->live()->minItems(1)->addActionLabel('Adicionar item')->columns(3)->schema([
                        Hidden::make('id'),
                        Select::make('item_id')->label('Item vendido')->required()->searchable()->live()
                            ->options(fn (): array => Item::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('unit_value', $state ? (Item::find($state)?->product?->sale_price ?? '0.00') : '0.00')),
                        TextInput::make('quantity')->label('Quantidade vendida')->integer()->minValue(1)->default(1)->required()->live(onBlur: true),
                        TextInput::make('unit_value')->label('Preço de venda por unidade')->numeric()->minValue(0)->step('0.01')->prefix('R$')->required()->live(onBlur: true),
                    ]),
                ]),
            Section::make('Frete, desconto e total')->columns(2)->columnSpanFull()->schema([
                TextInput::make('shipping_cost')->label('Frete cobrado do cliente')->numeric()->minValue(0)->step('0.01')->prefix('R$')->default('0.00')->required()->live(onBlur: true),
                TextInput::make('discount')->label('Desconto na venda')->numeric()->minValue(0)->step('0.01')->prefix('R$')->default('0.00')->required()->live(onBlur: true),
                Text::make(fn (Get $get): string => 'Total a receber: '.self::total($get))->weight('bold')->columnSpanFull(),
                Textarea::make('notes')->label('Observações')->rows(3)->columnSpanFull(),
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
