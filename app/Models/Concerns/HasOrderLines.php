<?php

namespace App\Models\Concerns;

use App\Models\Item;
use App\Money;
use App\OrderAllocation;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Order header (purchase or sale) made of item lines. Every write goes through place()/revise()/delete(),
 * which run in one transaction: header totals, allocated shipping/discount shares and stock stay consistent.
 *
 * @property int|string|null $shipping_cost
 * @property int|string|null $discount
 */
trait HasOrderLines
{
    /** @return HasMany<*, $this> */
    abstract public function lines(): HasMany;

    /** +1 when the order adds stock (purchase), -1 when it takes stock out (sale). */
    abstract protected function stockSign(): int;

    /** @return array{lines: string, values: string, stock: string} */
    abstract protected function messages(): array;

    /** @param array<string, mixed> $data header fields plus `lines` (rows with optional `id`, `item_id`, `quantity`, `unit_value`) */
    public static function place(array $data): static
    {
        return (new static)->revise($data);
    }

    /**
     * Creates or updates the header and syncs its lines: rows with an `id` are updated, rows without are added,
     * and existing lines missing from `lines` are removed. Without `lines`, current lines are kept and only re-allocated.
     *
     * @param  array<string, mixed>  $data
     */
    public function revise(array $data): static
    {
        return $this->getConnection()->transaction(function () use ($data): static {
            $existing = $this->exists ? $this->lines()->get()->keyBy('id') : collect();
            $before = $this->quantitiesByItem($existing->all()); // snapshot: updating the models below overwrites it
            $incoming = $data['lines'] ?? $existing->map(fn ($line): array => $line->only(['id', 'item_id', 'quantity', 'unit_value']))->values()->all();
            $this->fill(Arr::except($data, ['lines', 'total_value']));

            [$rows, $shipping, $discount] = $this->validated(array_values($incoming), $existing->keys()->all());
            $allocated = OrderAllocation::allocate($rows, $shipping, $discount);

            $this->shipping_cost = Money::decimal($shipping);
            $this->discount = Money::decimal($discount);
            $this->total_value = Money::decimal(array_sum(array_column($allocated, 'total_value')));
            $this->save();

            $keep = array_filter(array_column($rows, 'id'));
            $existing->except($keep)->each->delete();

            foreach ($rows as $index => $row) {
                $attributes = [
                    'item_id' => $row['item_id'], 'quantity' => $row['quantity'], 'unit_value' => Money::decimal(Money::cents($row['unit_value'])),
                    'shipping_share' => Money::decimal($allocated[$index]['shipping_share']),
                    'discount_share' => Money::decimal($allocated[$index]['discount_share']),
                    'total_value' => Money::decimal($allocated[$index]['total_value']),
                ];
                $row['id'] ? $existing[$row['id']]->update($attributes) : $this->lines()->create($attributes);
            }

            $this->moveStock($before, $this->quantitiesByItem($rows));
            $this->unsetRelation('lines');

            return $this;
        });
    }

    /**
     * Appends one line keeping the existing ones.
     *
     * @param  array{item_id: int, quantity: int, unit_value: string}  $line
     */
    public function addLine(array $line): static
    {
        $current = $this->lines()->get()->map(fn ($row): array => $row->only(['id', 'item_id', 'quantity', 'unit_value']))->all();

        return $this->revise(['lines' => [...$current, $line]]);
    }

    public function delete(): ?bool
    {
        return $this->getConnection()->transaction(function (): ?bool {
            if (! $this->exists) {
                return null;
            }

            $this->moveStock($this->quantitiesByItem($this->lines()->get()->all()), []);

            return parent::delete();
        });
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @param  list<int>  $knownIds
     * @return array{0: list<array{id: ?int, item_id: int, quantity: int, unit_value: string}>, 1: int, 2: int}
     */
    private function validated(array $lines, array $knownIds): array
    {
        $messages = $this->messages();

        if ($lines === []) {
            throw ValidationException::withMessages(['lines' => $messages['lines']]);
        }

        try {
            $shipping = Money::cents($this->shipping_cost);
            $discount = Money::cents($this->discount);
            $rows = array_map(fn (array $line): array => [
                'id' => filled($line['id'] ?? null) ? (int) $line['id'] : null,
                'item_id' => (int) ($line['item_id'] ?? 0),
                'quantity' => (int) ($line['quantity'] ?? 0),
                'unit_value' => Money::decimal(Money::cents($line['unit_value'] ?? null)),
            ], $lines);
            $subtotal = OrderAllocation::subtotal($rows);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['lines' => $messages['values']]);
        }

        $invalid = min($shipping, $discount) < 0 || $discount > $subtotal + $shipping;

        foreach ($rows as $row) {
            $invalid = $invalid || $row['quantity'] < 1 || $row['item_id'] < 1 || Money::cents($row['unit_value']) < 0
                || ($row['id'] !== null && ! in_array($row['id'], $knownIds, true));
        }

        if ($invalid) {
            throw ValidationException::withMessages(['lines' => $messages['values']]);
        }

        return [$rows, $shipping, $discount];
    }

    /**
     * @param  iterable<array<string, mixed>|object>  $lines
     * @return array<int, int>
     */
    private function quantitiesByItem(iterable $lines): array
    {
        $totals = [];

        foreach ($lines as $line) {
            $line = (array) (is_object($line) ? $line->getAttributes() : $line);
            $totals[(int) $line['item_id']] = ($totals[(int) $line['item_id']] ?? 0) + (int) $line['quantity'];
        }

        return $totals;
    }

    /**
     * Applies the net change per item, so a line moved or resized only touches the difference.
     * Decrements are conditional: stock never goes negative.
     *
     * @param  array<int, int>  $before
     * @param  array<int, int>  $after
     */
    private function moveStock(array $before, array $after): void
    {
        foreach (array_keys($before + $after) as $itemId) {
            $delta = $this->stockSign() * (($after[$itemId] ?? 0) - ($before[$itemId] ?? 0));

            if ($delta > 0) {
                Item::whereKey($itemId)->increment('quantity', $delta);
            } elseif ($delta < 0) {
                $updated = Item::whereKey($itemId)->where('quantity', '>=', -$delta)->decrement('quantity', -$delta);

                if ($updated !== 1) {
                    throw ValidationException::withMessages(['lines' => $this->messages()['stock']]);
                }
            }
        }
    }
}
