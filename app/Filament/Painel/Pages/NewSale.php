<?php

namespace App\Filament\Painel\Pages;

use App\Filament\Resources\Sales\SaleResource;
use App\Filament\Resources\Sales\Tables\SalesTable;
use App\Models\Item;
use App\Models\Sale;
use App\Money;
use App\OrderAllocation;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * "Nova venda" as a point of sale (design canvas, /painel only): tap catalog tiles to build a ticket,
 * then conclude. The sale is written by Sale::place(), the same path as the Filament create form, so
 * stock, allocation and cost snapshots follow the usual rules. /admin keeps the plain form.
 * Below the POS sits the sales history with period pills, as on the canvas ("Vendas" in the sidebar
 * opens this page).
 */
class NewSale extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'vendas/nova';

    protected static ?string $title = 'Vendas';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.painel.pages.new-sale';

    public string $search = '';

    public bool $onlyInStock = false;

    public ?string $customerName = null;

    public string $soldAt = '';

    public string $shippingCost = '0.00';

    public string $discount = '0.00';

    /** @var array<int, array{quantity: int, unit_value: string}> ticket lines keyed by item id, in the order added */
    public array $lines = [];

    /** History period pill: this_month, last_month or all. */
    public string $period = 'this_month';

    public static function canAccess(): bool
    {
        return SaleResource::canCreate();
    }

    public function mount(): void
    {
        $this->soldAt = now()->toDateString();
    }

    public function getHeading(): string|Htmlable
    {
        return 'Vendas';
    }

    /** Adds one unit of an item to the ticket, never beyond what is in stock. */
    public function addItem(int $itemId): void
    {
        $item = Item::query()->with('product')->whereKey($itemId)->where('is_active', true)->first();

        if ($item === null) {
            return;
        }

        if (! isset($this->lines[$itemId])) {
            if ($item->quantity < 1) {
                $this->notifyStockLimit($item);

                return;
            }

            // Same default as the sale form: the listing's price, else zero to be typed in.
            $this->lines[$itemId] = ['quantity' => 1, 'unit_value' => $item->product?->sale_price ?? '0.00'];

            return;
        }

        $this->increment($itemId);
    }

    public function increment(int $itemId): void
    {
        if (! isset($this->lines[$itemId])) {
            return;
        }

        $stock = (int) Item::query()->whereKey($itemId)->value('quantity');

        if ($this->lines[$itemId]['quantity'] >= $stock) {
            $this->notifyStockLimit(Item::find($itemId));

            return;
        }

        $this->lines[$itemId]['quantity']++;
    }

    /** One unit less; at one unit the line leaves the ticket. */
    public function decrement(int $itemId): void
    {
        if (! isset($this->lines[$itemId])) {
            return;
        }

        if ($this->lines[$itemId]['quantity'] <= 1) {
            unset($this->lines[$itemId]);

            return;
        }

        $this->lines[$itemId]['quantity']--;
    }

    public function conclude(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->validate([
            'customerName' => ['nullable', 'string', 'max:255'],
            'soldAt' => ['required', 'date'],
            'shippingCost' => ['required', 'numeric', 'min:0'],
            'discount' => ['required', 'numeric', 'min:0'],
            'lines.*.quantity' => ['required', 'integer', 'min:1'],
            'lines.*.unit_value' => ['required', 'numeric', 'min:0'],
        ], attributes: [
            'customerName' => 'cliente', 'soldAt' => 'data', 'shippingCost' => 'frete cobrado', 'discount' => 'desconto',
            'lines.*.quantity' => 'quantidade', 'lines.*.unit_value' => 'preço',
        ]);

        try {
            Sale::place([
                'customer_name' => filled($this->customerName) ? $this->customerName : null,
                'sold_at' => $this->soldAt,
                'shipping_cost' => $this->shippingCost,
                'discount' => $this->discount,
                'lines' => collect($this->lines)->map(fn (array $line, int $itemId): array => [
                    'item_id' => $itemId, 'quantity' => (int) $line['quantity'], 'unit_value' => (string) $line['unit_value'],
                ])->values()->all(),
            ]);
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title('Não deu para concluir a venda')
                ->body(collect($exception->errors())->flatten()->first())->send();

            return;
        }

        Notification::make()->success()->title('Venda registrada')->send();
        // Stay on the POS for the next sale; the new one shows up in the history below.
        $this->reset('customerName', 'shippingCost', 'discount', 'lines');
        $this->soldAt = now()->toDateString();
        $this->resetTable();
    }

    /**
     * History under the POS: the shared SalesTable columns and filter, scoped to the period pill.
     * Rows open the sale's edit page; bulk delete stays on the full history page.
     */
    public function table(Table $table): Table
    {
        return SalesTable::configure($table)
            ->query(fn (): Builder => $this->periodQuery(Sale::query()))
            ->recordUrl(fn (Sale $record): string => SaleResource::getUrl('edit', ['record' => $record]))
            ->recordActions([
                Action::make('edit')->label('Editar')->icon('heroicon-m-pencil-square')->link()
                    ->url(fn (Sale $record): string => SaleResource::getUrl('edit', ['record' => $record])),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Nenhuma venda neste período')
            ->defaultPaginationPageOption(10);
    }

    /** @return array<string, string> pill key => label, e.g. this_month => "Dezembro" */
    public function periods(): array
    {
        return [
            'this_month' => Str::ucfirst(now()->translatedFormat('F')),
            'last_month' => Str::ucfirst(now()->startOfMonth()->subMonthNoOverflow()->translatedFormat('F')),
            'all' => 'Todas',
        ];
    }

    public function updatedPeriod(): void
    {
        if (! array_key_exists($this->period, $this->periods())) {
            $this->period = 'this_month';
        }

        $this->resetTable();
    }

    /** @param  Builder<Sale>  $query */
    private function periodQuery(Builder $query): Builder
    {
        $month = match ($this->period) {
            'last_month' => now()->startOfMonth()->subMonthNoOverflow(),
            'all' => null,
            default => now()->startOfMonth(),
        };

        return $month instanceof CarbonInterface
            ? $query->whereDate('sold_at', '>=', $month->toDateString())->whereDate('sold_at', '<=', $month->copy()->endOfMonth()->toDateString())
            : $query;
    }

    /**
     * Active items for the tiles, with their listing price and the photo to show.
     *
     * @return Collection<int, Item>
     */
    public function catalog(): Collection
    {
        return Item::query()
            ->where('is_active', true)
            ->with(['product.images', 'primaryImage'])
            ->when(filled($this->search), fn ($query) => $query->where('name', 'like', '%'.trim($this->search).'%'))
            ->when($this->onlyInStock, fn ($query) => $query->where('quantity', '>', 0))
            ->orderBy('name')
            ->limit(60)
            ->get();
    }

    /** Photo for a tile: the listing's first image, else the item's primary one. */
    public function photoUrl(Item $item): ?string
    {
        return ($item->product?->images->first() ?? $item->primaryImage)?->url;
    }

    /**
     * Ticket figures in cents. Profit has the meaning ProfitReport uses: what is received minus the
     * pieces' current average cost (no packaging or fees, which a sale does not record).
     *
     * @return array{lines: list<array{item: Item, quantity: int, unit_value: string, price: ?int, cost: int, total: ?int}>, pieces: int, subtotal: ?int, shipping: ?int, discount: ?int, total: ?int, cost: int, profit: ?int, margin: ?float}
     */
    public function ticket(): array
    {
        $items = Item::query()->whereKey(array_keys($this->lines))->get()->keyBy('id');
        $lines = [];
        $cost = 0;

        foreach ($this->lines as $itemId => $line) {
            $item = $items[$itemId] ?? null;

            if ($item === null) {
                continue;
            }

            $unitCost = Money::cents($item->average_cost);
            $cost += $unitCost * (int) $line['quantity'];
            $price = $this->cents($line['unit_value']);
            $lines[] = [
                'item' => $item, 'quantity' => (int) $line['quantity'], 'unit_value' => (string) $line['unit_value'],
                'price' => $price, 'cost' => $unitCost, 'total' => $price === null ? null : $price * (int) $line['quantity'],
            ];
        }

        $shipping = $this->cents($this->shippingCost);
        $discount = $this->cents($this->discount);
        $subtotal = in_array(null, array_column($lines, 'total'), true) ? null : array_sum(array_column($lines, 'total'));
        $total = $subtotal === null || $shipping === null || $discount === null ? null
            : OrderAllocation::total(array_values($this->lines), $this->shippingCost, $this->discount);
        $profit = $total === null ? null : $total - $cost;

        return [
            'lines' => $lines,
            'pieces' => array_sum(array_column($lines, 'quantity')),
            'subtotal' => $subtotal, 'shipping' => $shipping, 'discount' => $discount, 'total' => $total,
            'cost' => $cost, 'profit' => $profit,
            'margin' => $profit === null ? null : ($total > 0 ? round($profit * 100 / $total, 1) : 0.0),
        ];
    }

    /** Badge colour for the ticket's margin, the same thresholds as the sales history. */
    public function marginColor(float $margin): string
    {
        return SalesTable::marginColor($margin);
    }

    private function cents(string|int|float|null $value): ?int
    {
        try {
            return Money::cents($value);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function notifyStockLimit(?Item $item): void
    {
        Notification::make()->warning()
            ->title($item && $item->quantity > 0 ? "Só há {$item->quantity} em estoque" : 'Sem estoque')
            ->body($item?->name)
            ->send();
    }
}
