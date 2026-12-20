<?php

namespace App\Models;

use App\ItemCost;
use App\Money;
use Database\Factories\SellsFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class Sells extends Model
{
    /** @use HasFactory<SellsFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'item_id', 'quantity', 'unit_value', 'shipping_cost', 'discount',
        'sold_at', 'customer_name', 'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'item_id' => 'integer',
            'quantity' => 'integer',
            'unit_value' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'discount' => 'decimal:2',
            'total_value' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'sold_at' => 'date',
        ];
    }

    /** @param array<string, mixed> $options */
    public function save(array $options = []): bool
    {
        return $this->getConnection()->transaction(function () use ($options): bool {
            $previous = $this->exists ? static::query()->lockForUpdate()->findOrFail($this->getKey()) : null;

            if ($this->quantity < 1) {
                throw ValidationException::withMessages(['quantity' => 'A quantidade deve ser maior que zero.']);
            }

            $unitValue = Money::cents($this->unit_value);
            $shipping = Money::cents($this->shipping_cost);
            $discount = Money::cents($this->discount);
            $subtotal = ($this->quantity * $unitValue) + $shipping;

            if ($unitValue < 0 || $shipping < 0 || $discount < 0 || $discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => 'Os valores devem ser positivos e o desconto não pode superar o total.']);
            }

            $this->shipping_cost = Money::decimal($shipping);
            $this->discount = Money::decimal($discount);
            $this->total_value = Money::decimal($subtotal - $discount);

            if (! parent::save($options)) {
                return false;
            }

            if ($previous) {
                Item::whereKey($previous->item_id)->increment('quantity', $previous->quantity);
            }

            $reserved = Item::whereKey($this->item_id)
                ->where('quantity', '>=', $this->quantity)
                ->decrement('quantity', $this->quantity);

            if ($reserved !== 1) {
                throw ValidationException::withMessages(['quantity' => 'Quantidade indisponível no estoque.']);
            }

            ItemCost::recalculate($this->item_id);
            if ($previous && $previous->item_id !== $this->item_id) {
                ItemCost::recalculate($previous->item_id);
            }
            $this->setAttribute('unit_cost', static::whereKey($this->getKey())->value('unit_cost'))->syncOriginalAttribute('unit_cost');

            $this->unsetRelation('item');

            return true;
        });
    }

    public function delete(): ?bool
    {
        return $this->getConnection()->transaction(function (): ?bool {
            if (! $this->exists) {
                return null;
            }

            $previous = static::query()->lockForUpdate()->findOrFail($this->getKey());
            $deleted = parent::delete();

            if ($deleted) {
                Item::whereKey($previous->item_id)->increment('quantity', $previous->quantity);
                ItemCost::recalculate($previous->item_id);
            }

            return $deleted;
        });
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
