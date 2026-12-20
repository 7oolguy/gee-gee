<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Money;
use App\ProfitSimulation;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Exists;
use InvalidArgumentException;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('O que vamos vender?')
                ->description('Escolha um item do estoque e prepare como ele aparecerá na Loja. Um anúncio não altera o estoque.')
                ->extraAttributes(self::step(1))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('item_id')
                        ->label('Item do estoque')
                        ->relationship('item', 'name')
                        ->searchable()->preload()->required()
                        ->unique(ignoreRecord: true)
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                            $item = $state ? Item::find($state) : null;
                            $set('title', $item?->name);
                            $set('description', $item?->description);
                            $set('images', []);
                            $set('cost_source', 'average');
                            self::loadCostSource($get, $set);
                        })
                        ->helperText('Cada item tem um anúncio. As compras e vendas continuam no inventário.'),
                    TextInput::make('title')->label('Nome na Loja')->required()->maxLength(255),
                    Textarea::make('description')->label('Descrição para quem vai comprar')->rows(3)->columnSpanFull(),
                    self::amount('sale_price', 'Preço anunciado por unidade')
                        ->required()->live(onBlur: true)
                        ->afterStateUpdated(fn (Set $set, mixed $state) => $set('simulation_price', $state)),
                    Toggle::make('is_active')->label('Disponível no catálogo')->default(false)
                        ->helperText('Ative quando o preço e as fotos estiverem prontos. Desligado, o anúncio fica em preparação.'),
                    Select::make('images')
                        ->label('Fotos que aparecerão no anúncio')
                        ->multiple()
                        ->relationship('images', 'name', modifyQueryUsing: fn (Builder $query, Get $get): Builder => $query->where('item_images.item_id', $get('item_id') ?: 0))
                        ->getOptionLabelFromRecordUsing(fn (ItemImage $record): string => $record->alt_text ?: $record->name ?: 'Foto '.$record->id)
                        ->exists(table: 'item_images', column: 'id', modifyRuleUsing: fn (Exists $rule, Get $get): Exists => $rule->where('item_id', $get('item_id') ?: 0))
                        ->validationMessages(['exists' => 'Escolha apenas fotos cadastradas neste item.'])
                        ->preload()->searchable()->live()->maxItems(12)
                        ->required(fn (Get $get): bool => (bool) $get('is_active'))
                        ->helperText('Selecione uma ou mais fotos já cadastradas no item. A primeira na ordem do item será a capa.')
                        ->columnSpanFull(),
                    View::make('filament.products.photos')
                        ->viewData(fn (Get $get): array => [
                            'images' => ItemImage::query()->where('item_id', $get('item_id') ?: 0)
                                ->whereIn('id', $get('images') ?? [])->orderBy('sort_order')->orderBy('id')->get(),
                        ])->columnSpanFull(),
                ]),
            Section::make('Quanto custou comprar?')
                ->description('Começamos pela média das compras. Você pode escolher uma compra antiga ou testar outros valores sem mudar o histórico. Esses ajustes valem apenas para esta simulação.')
                ->extraAttributes(self::step(2))
                ->columns(2)->columnSpanFull()
                ->schema([
                    Select::make('cost_source')->label('Usar como ponto de partida')
                        ->options(fn (Get $get): array => self::costSources($get))
                        ->default('average')->saved(false)->live()
                        ->afterStateHydrated(fn (Get $get, Set $set) => self::loadCostSource($get, $set))
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::loadCostSource($get, $set))
                        ->columnSpanFull(),
                    TextInput::make('source_quantity')->label('Quantidade comprada no lote')
                        ->numeric()->integer()->minValue(1)->maxValue(1000000)->saved(false)->live(onBlur: true)
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateSource($get, $set)),
                    self::amount('source_unit_value', 'Valor de compra por unidade')->saved(false)->live(onBlur: true)
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateSource($get, $set)),
                    self::amount('source_shipping_cost', 'Frete rateado a este item')->saved(false)->live(onBlur: true)
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateSource($get, $set)),
                    self::amount('source_discount', 'Desconto rateado a este item')->saved(false)->live(onBlur: true)
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateSource($get, $set)),
                    self::amount('source_total', 'Custo total do lote')->readOnly()->saved(false)
                        ->helperText('Itens + frete − desconto. Na média, usamos o total real das compras; ao editar, recalculamos pelos valores acima.')
                        ->columnSpanFull(),
                ]),
            Section::make('Vamos testar o preço?')
                ->key('profit-simulation')
                ->description('Mude os valores e veja o resultado. O preço anunciado só muda quando você clicar em “Usar este preço no anúncio” e salvar.')
                ->extraAttributes(self::step(3))
                // Inputs on the left, the result beside them on wide screens (stacked below xl).
                ->columns(['xl' => 3])->columnSpanFull()
                ->schema([
                    Grid::make(2)->columnSpan(['xl' => 2])->schema([
                        self::amount('simulation_price', 'Por quanto vender cada unidade?')->saved(false)->live(onBlur: true)
                            ->afterStateHydrated(fn (Set $set, ?Product $record) => $set('simulation_price', $record?->sale_price ?? '0.00')),
                        TextInput::make('simulation_quantity')->label('Quantas unidades quer simular?')
                            ->numeric()->integer()->minValue(1)->maxValue(10000)->default(1)->saved(false)->live(onBlur: true),
                        self::amount('packaging_cost', 'Embalagem por unidade')->default('0.00')->required()->live(onBlur: true),
                        self::amount('shipping_cost', 'Frete da venda pago por vocês')->default('0.00')->required()->live(onBlur: true)
                            ->helperText('Valor por pedido. Se o cliente pagar todo o frete, informe zero.'),
                        self::amount('other_cost', 'Outras despesas do pedido')->default('0.00')->required()->live(onBlur: true),
                        self::amount('simulation_discount', 'Desconto para o cliente neste pedido')->default('0.00')->saved(false)->live(onBlur: true),
                        TextInput::make('fee_percent')->label('Taxa da maquininha ou plataforma')
                            ->numeric()->step('0.01')->rules(['decimal:0,2'])->minValue(0)->maxValue(100)->suffix('%')->default('0.00')->required()->live(onBlur: true)
                            ->helperText('Percentual cobrado sobre a venda depois do desconto.'),
                        TextInput::make('target_margin')->label('Quanto da venda você quer ter de lucro?')
                            ->numeric()->step('0.01')->rules(['decimal:0,2'])->minValue(0)->maxValue(99.99)->suffix('%')->default('30.00')->required()->live(onBlur: true),
                    ]),
                    Group::make([
                        View::make('filament.products.simulation')
                            ->viewData(fn (Get $get): array => self::simulationData($get)),
                    ])->columnSpan(['xl' => 1])->extraAttributes(['class' => 'gg-sim-result-col']),
                ])
                ->footerActions([
                    Action::make('useSuggestedPrice')->label('Testar o preço sugerido')->color('gray')
                        ->disabled(fn (Get $get): bool => ! isset(self::simulationData($get)['result']['target_price']))
                        ->action(function (Get $get, Set $set): void {
                            $price = self::simulationData($get)['result']['target_price'] ?? null;
                            if ($price !== null) {
                                $set('simulation_price', Money::decimal($price));
                            }
                        }),
                    Action::make('applySimulatedPrice')->label('Usar este preço no anúncio')
                        ->action(fn (Get $get, Set $set) => $set('sale_price', $get('simulation_price'))),
                ]),
        ]);
    }

    /**
     * Marks a section as a numbered step: the /painel theme draws the number in a circle before
     * its heading (forms/pricing.css). Elsewhere the attributes are inert.
     *
     * @return array<string, string>
     */
    private static function step(int $number): array
    {
        return ['class' => 'gg-step', 'style' => "--gg-step: '{$number}'"];
    }

    private static function amount(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->numeric()->minValue(0)->maxValue(99999999.99)->step('0.01')->rules(['decimal:0,2'])->prefix('R$');
    }

    /** @return array<string, string> */
    private static function costSources(Get $get): array
    {
        $options = ['average' => 'Média de todas as compras', 'manual' => 'Preencher um cenário do zero'];
        $lines = PurchaseItem::query()->with('purchase')->where('item_id', $get('item_id') ?: 0)
            ->orderByDesc(Purchase::select('purchased_at')->whereColumn('purchases.id', 'purchase_items.purchase_id'))->latest('id')->get();

        foreach ($lines as $line) {
            $options[(string) $line->id] = $line->purchase->purchased_at->format('d/m/Y').' · '.$line->purchase->supplier.' · '.$line->quantity.' un. × '.Money::format(Money::cents($line->unit_value));
        }

        return $options;
    }

    /** Frete e desconto vêm do rateio já gravado em cada linha de compra do item. */
    public static function loadCostSource(Get $get, Set $set): void
    {
        $query = PurchaseItem::query()->where('item_id', $get('item_id') ?: 0);
        $source = $get('cost_source') ?? 'average';
        $lines = $source === 'manual' ? collect() : $query->when($source !== 'average', fn (Builder $query): Builder => $query->whereKey($source))->get();
        $quantity = (int) $lines->sum('quantity');
        $subtotal = $lines->sum(fn (PurchaseItem $line): int => $line->quantity * Money::cents($line->unit_value));
        $shipping = $lines->sum(fn (PurchaseItem $line): int => Money::cents($line->shipping_share));
        $discount = $lines->sum(fn (PurchaseItem $line): int => Money::cents($line->discount_share));
        $total = $lines->sum(fn (PurchaseItem $line): int => Money::cents($line->total_value));

        $set('source_quantity', $quantity ?: 1);
        $set('source_unit_value', Money::decimal($quantity > 0 ? intdiv($subtotal + intdiv($quantity, 2), $quantity) : 0));
        $set('source_shipping_cost', Money::decimal($shipping));
        $set('source_discount', Money::decimal($discount));
        $set('source_total', $quantity > 0 ? Money::decimal($total) : null);
    }

    public static function recalculateSource(Get $get, Set $set): void
    {
        try {
            $total = Money::subtotal($get('source_quantity'), $get('source_unit_value'), $get('source_shipping_cost')) - Money::cents($get('source_discount'));
            $set('source_total', Money::decimal($total));
        } catch (InvalidArgumentException) {
            $set('source_total', null);
        }
    }

    /** @return array<string, mixed> */
    public static function simulationData(Get $get): array
    {
        $item = Item::find($get('item_id'));
        $base = ['stock' => $item?->quantity, 'result' => null, 'unitCost' => null];

        if (! $item || $get('source_total') === null || $get('source_total') === '') {
            return $base + ['message' => 'Escolha um item com compras registradas ou preencha os custos de um cenário manual.'];
        }

        try {
            $sourceQuantity = (int) $get('source_quantity');
            $quantity = (int) ($get('simulation_quantity') ?? 1);
            $total = Money::cents($get('source_total'));
            $price = Money::cents($get('simulation_price'));
            $shipping = Money::cents($get('shipping_cost'));
            $packaging = Money::cents($get('packaging_cost'));
            $other = Money::cents($get('other_cost'));
            $discount = Money::cents($get('simulation_discount'));
            $fee = Money::cents($get('fee_percent'));
            $margin = Money::cents($get('target_margin'));

            if ($sourceQuantity < 1 || $sourceQuantity > 1000000 || $quantity < 1 || $quantity > 10000 || min($total, $price, $shipping, $packaging, $other, $discount, $fee, $margin) < 0 || max($total, $price, $shipping, $packaging, $other, $discount) > 9999999999 || $discount > $price * $quantity || $fee > 10000 || $margin >= 10000) {
                return $base + ['message' => 'Confira os valores: quantidades maiores que zero, custos positivos e desconto até o valor da venda.'];
            }

            $unitCost = intdiv($total + intdiv($sourceQuantity, 2), $sourceQuantity);
            $result = ProfitSimulation::calculate($unitCost, $price, $quantity, $shipping, $packaging, $other, $discount, $fee, $margin);

            return ['stock' => $item->quantity, 'result' => $result, 'unitCost' => $unitCost, 'quantity' => $quantity, 'targetMargin' => $margin / 100, 'message' => null];
        } catch (InvalidArgumentException) {
            return $base + ['message' => 'Use valores em reais com até duas casas decimais.'];
        }
    }
}
