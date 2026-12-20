<?php

namespace App\Filament\Resources\Purchases\Schemas;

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
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Purchase form laid out as on the design canvas: header fields in one row, lines as a table with
 * each line's share of freight and discount, and a summary card beside freight/discount/notes.
 * Every figure comes from OrderAllocation, the same split Purchase::place() stores.
 */
class PurchaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Compra')
                ->description('Ao salvar, as peças entram no estoque e o custo médio é recalculado.')
                ->columnSpanFull()
                ->schema([
                    Grid::make(['md' => 2, 'xl' => 4])->schema([
                        TextInput::make('supplier')->label('Fornecedor')->required()->maxLength(255)
                            ->placeholder('Ex.: Shopee, Amazon, nome da loja'),
                        TextInput::make('cnpj')->label('CNPJ (opcional)')->maxLength(20)->placeholder('00.000.000/0000-00'),
                        DatePicker::make('purchased_at')->label('Data da compra')->default(now())->required(),
                        TextInput::make('url')->label('Link do pedido')->url()->maxLength(500)->placeholder('https://'),
                    ]),
                ]),
            Section::make('Itens')
                ->description('Frete e desconto são divididos pelo valor de cada linha.')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('lines')->hiddenLabel()->live()->minItems(1)->addActionLabel('Adicionar item')
                        ->table([
                            TableColumn::make('Item')->markAsRequired(),
                            TableColumn::make('Qtd.')->markAsRequired()->width('6rem'),
                            TableColumn::make('Valor unit.')->markAsRequired()->width('9rem'),
                            TableColumn::make('+ Frete')->alignment(Alignment::End)->width('7rem'),
                            TableColumn::make('− Desc.')->alignment(Alignment::End)->width('7rem'),
                            TableColumn::make('Total')->alignment(Alignment::End)->width('7.5rem'),
                            TableColumn::make('Custo/un.')->alignment(Alignment::End)->width('7rem'),
                        ])
                        ->schema([
                            Hidden::make('id'),
                            Select::make('item_id')->label('Item')->required()->searchable()
                                ->options(fn (): array => Item::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->createOptionForm([
                                    TextInput::make('name')->label('Nome do Item')->required()->maxLength(255)
                                        ->live(onBlur: true)->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                                    TextInput::make('slug')->label('Slug')->required()->maxLength(255),
                                    Textarea::make('description')->label('Descrição')->rows(2),
                                ])
                                ->createOptionUsing(fn (array $data): int => Item::create($data)->getKey()),
                            TextInput::make('quantity')->label('Qtd.')->required()->numeric()->integer()->minValue(1)->default(1)->live(onBlur: true),
                            TextInput::make('unit_value')->label('Valor unit.')->required()->numeric()->minValue(0)->prefix('R$')->live(onBlur: true),
                            self::lineCell('shipping_share'),
                            self::lineCell('discount_share'),
                            self::lineCell('total_value'),
                            self::lineCell('unit_cost'),
                        ]),
                ]),
            Grid::make(['lg' => 3])->columnSpanFull()->schema([
                Section::make('Frete, desconto e observações')->columns(2)->columnSpan(['lg' => 2])->schema([
                    TextInput::make('shipping_cost')->label('Frete')->required()->numeric()->minValue(0)->prefix('R$')->default('0.00')->live(onBlur: true),
                    TextInput::make('discount')->label('Desconto')->required()->numeric()->minValue(0)->prefix('R$')->default('0.00')->live(onBlur: true),
                    Textarea::make('notes')->label('Observações')->rows(2)->columnSpanFull()
                        ->placeholder('Código de rastreio, nota fiscal, status da entrega...'),
                ]),
                View::make('filament.orders.summary')
                    ->viewData(fn (Get $get): array => self::summary($get) + ['totalLabel' => 'Total da compra'])
                    ->columnSpan(['lg' => 1]),
            ]),
        ]);
    }

    /**
     * Read-only cell with one figure of this line's allocation. The figure needs every line plus the
     * header freight/discount, so it reads them two levels up and finds this line by its item key.
     *
     * @param  'shipping_share'|'discount_share'|'total_value'|'unit_cost'  $figure
     */
    private static function lineCell(string $figure): Text
    {
        return Text::make(function (Get $get, Component $component) use ($figure): string {
            try {
                $lines = $get('../../lines') ?? [];
                $allocation = array_combine(
                    array_keys($lines),
                    OrderAllocation::allocate(array_values($lines), Money::cents($get('../../shipping_cost')), Money::cents($get('../../discount'))),
                );
                $line = $allocation[Str::afterLast($component->getContainer()->getStatePath(), '.')] ?? null;
            } catch (InvalidArgumentException) {
                return '—';
            }

            if ($line === null) {
                return '—';
            }

            $quantity = (int) $get('quantity');

            return match ($figure) {
                'shipping_share' => Money::format($line['shipping_share']),
                'discount_share' => Money::format($line['discount_share']),
                'total_value' => Money::format($line['total_value']),
                // Display only: the stored average cost is computed by ItemCost when the purchase is saved.
                'unit_cost' => $quantity > 0 ? Money::format((int) round($line['total_value'] / $quantity)) : '—',
            };
        })->extraAttributes([
            'class' => 'gg-order-line-figure',
            // Shown before the value when the table stacks on narrow screens and loses its header.
            'data-label' => ['shipping_share' => '+ Frete', 'discount_share' => '− Desc.', 'total_value' => 'Total', 'unit_cost' => 'Custo/un.'][$figure],
        ]);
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
