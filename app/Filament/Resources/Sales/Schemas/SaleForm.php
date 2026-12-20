<?php

namespace App\Filament\Resources\Sales\Schemas;

use App\Models\Item;
use App\Money;
use App\OrderAllocation;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use InvalidArgumentException;

/**
 * Sale form laid out as on the design canvas: customer and date, lines as a table with their
 * total, and a summary card ("Total a receber") beside freight/discount/notes. Figures come from
 * OrderAllocation, the same rules Sale::place() stores.
 */
class SaleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Registrar uma venda')
                ->description('Uma venda pode ter vários itens. A Loja é o catálogo; aqui fica o histórico de vendas realizadas.')
                ->columns(2)->columnSpanFull()->schema([
                    TextInput::make('customer_name')->label('Cliente')->maxLength(255),
                    DatePicker::make('sold_at')->label('Data da venda')->default(now())->required(),
                ]),
            Section::make('Itens vendidos')
                ->description('O estoque é reduzido ao salvar e devolvido se a venda for excluída. Frete e desconto são divididos pelo valor de cada linha.')
                ->columnSpanFull()->schema([
                    Repeater::make('lines')->hiddenLabel()->live()->minItems(1)->addActionLabel('Adicionar item')
                        ->table([
                            TableColumn::make('Item')->markAsRequired(),
                            TableColumn::make('Qtd.')->markAsRequired()->width('6rem'),
                            TableColumn::make('Preço/un.')->markAsRequired()->width('9rem'),
                            TableColumn::make('Total')->alignment(Alignment::End)->width('8rem'),
                        ])
                        ->schema([
                            Hidden::make('id'),
                            Select::make('item_id')->label('Item')->required()->searchable()->live()
                                ->options(fn (): array => Item::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('unit_value', $state ? (Item::find($state)?->product?->sale_price ?? '0.00') : '0.00')),
                            TextInput::make('quantity')->label('Qtd.')->integer()->minValue(1)->default(1)->required()->live(onBlur: true),
                            TextInput::make('unit_value')->label('Preço/un.')->numeric()->minValue(0)->step('0.01')->prefix('R$')->required()->live(onBlur: true),
                            Text::make(fn (Get $get): string => self::lineTotal($get))->extraAttributes(['class' => 'gg-order-line-figure', 'data-label' => 'Total']),
                        ]),
                ]),
            Grid::make(['lg' => 3])->columnSpanFull()->schema([
                Section::make('Frete, desconto e observações')->columns(2)->columnSpan(['lg' => 2])->schema([
                    TextInput::make('shipping_cost')->label('Frete cobrado')->helperText('Frete pago pelo cliente.')
                        ->numeric()->minValue(0)->step('0.01')->prefix('R$')->default('0.00')->required()->live(onBlur: true),
                    TextInput::make('discount')->label('Desconto')->helperText('Valor total do desconto nesta venda.')
                        ->numeric()->minValue(0)->step('0.01')->prefix('R$')->default('0.00')->required()->live(onBlur: true),
                    Textarea::make('notes')->label('Observações')->rows(2)->columnSpanFull(),
                ]),
                View::make('filament.orders.summary')
                    ->viewData(fn (Get $get): array => self::summary($get) + ['totalLabel' => 'Total a receber'])
                    ->columnSpan(['lg' => 1]),
            ]),
        ]);
    }

    /** Quantity × unit price of one line, before its share of freight and discount. */
    private static function lineTotal(Get $get): string
    {
        try {
            return Money::format(OrderAllocation::subtotal([['quantity' => $get('quantity'), 'unit_value' => $get('unit_value')]]));
        } catch (InvalidArgumentException) {
            return '—';
        }
    }

    /**
     * Figures for the summary card; null amounts when a value can't be parsed yet (shown as "—").
     *
     * @return array{pieces: int, subtotal: ?string, shipping: ?string, discount: ?string, total: ?string}
     */
    private static function summary(Get $get): array
    {
        $lines = array_values($get('lines') ?? []);
        $pieces = array_sum(array_map(fn (array $line): int => (int) ($line['quantity'] ?? 0), $lines));

        try {
            return [
                'pieces' => $pieces,
                'subtotal' => Money::format(OrderAllocation::subtotal($lines)),
                'shipping' => Money::format(Money::cents($get('shipping_cost'))),
                'discount' => Money::format(Money::cents($get('discount'))),
                'total' => Money::format(OrderAllocation::total($lines, $get('shipping_cost'), $get('discount'))),
            ];
        } catch (InvalidArgumentException) {
            return ['pieces' => $pieces, 'subtotal' => null, 'shipping' => null, 'discount' => null, 'total' => null];
        }
    }
}
