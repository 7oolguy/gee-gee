<?php

namespace App\Filament\Resources\Sells\Schemas;

use App\Models\Item;
use App\Money;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use InvalidArgumentException;

class SellsForm
{
    public static function configure(Schema $schema, bool $includeItemSelect = true): Schema
    {
        $fields = [];

        if ($includeItemSelect) {
            $fields[] = Select::make('item_id')->label('Item vendido')->relationship('item', 'name')
                ->searchable()->preload()->required()->live()
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                    $set('unit_value', $state ? (Item::find($state)?->product?->sale_price ?? '0.00') : '0.00');
                    self::recalculate($get, $set);
                });
        }

        $fields = array_merge($fields, [
            TextInput::make('quantity')->label('Quantidade vendida')->integer()->minValue(1)->default(1)->required()
                ->helperText('O estoque é reduzido ao salvar e devolvido se esta venda for excluída.'),
            self::amount('unit_value', 'Preço de venda por unidade')->required(),
            self::amount('shipping_cost', 'Frete cobrado do cliente')->default('0.00')->required(),
            self::amount('discount', 'Desconto na venda')->default('0.00')->required()
                ->maxValue(function (Get $get): string {
                    try {
                        return Money::decimal(Money::subtotal($get('quantity'), $get('unit_value'), $get('shipping_cost')));
                    } catch (InvalidArgumentException) {
                        return '0.00';
                    }
                }),
            TextInput::make('total_value')->label('Total a receber')->prefix('R$')->readOnly()->saved(false)
                ->afterStateHydrated(function (Get $get, Set $set): void {
                    self::recalculate($get, $set);
                }),
            DatePicker::make('sold_at')->label('Data da venda')->default(now())->required(),
            TextInput::make('customer_name')->label('Nome do cliente')->maxLength(255),
            Textarea::make('notes')->label('Observações')->rows(3)->columnSpanFull(),
        ]);

        foreach ($fields as $field) {
            if (in_array($field->getName(), ['quantity', 'unit_value', 'shipping_cost', 'discount'], true)) {
                $field->live(onBlur: true)->afterStateUpdated(fn (Get $get, Set $set) => self::recalculate($get, $set));
            }
        }

        return $schema->components([
            Section::make('Registrar uma venda')->description('Informe o que foi vendido. A Loja é o catálogo; aqui fica o histórico de vendas realizadas.')
                ->columns(2)->schema($fields)->columnSpanFull(),
        ]);
    }

    private static function amount(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->numeric()->minValue(0)->maxValue(99999999.99)->step('0.01')->rules(['decimal:0,2'])->prefix('R$');
    }

    public static function recalculate(Get $get, Set $set): void
    {
        try {
            $total = Money::subtotal($get('quantity'), $get('unit_value'), $get('shipping_cost')) - Money::cents($get('discount'));
            $set('total_value', Money::decimal(max(0, $total)));
        } catch (InvalidArgumentException) {
            $set('total_value', null);
        }
    }
}
