<?php

namespace App\Models;

use App\ItemCost;
use App\Money;
use Database\Factories\PurchaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class Purchase extends Model
{
    /** @use HasFactory<PurchaseFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'item_id', 'supplier', 'cnpj', 'url', 'quantity', 'unit_value',
        'shipping_cost', 'discount', 'total_value', 'purchased_at', 'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'item_id' => 'integer', 'quantity' => 'integer', 'unit_value' => 'decimal:2',
            'shipping_cost' => 'decimal:2', 'discount' => 'decimal:2',
            'total_value' => 'decimal:2', 'purchased_at' => 'date',
        ];
    }

    /** @param array<string, mixed> $options */
    public function save(array $options = []): bool
    {
        return $this->getConnection()->transaction(function () use ($options): bool {
            $previous = $this->exists ? static::query()->lockForUpdate()->findOrFail($this->getKey()) : null;
            $unitValue = Money::cents($this->unit_value);
            $shipping = Money::cents($this->shipping_cost);
            $discount = Money::cents($this->discount);
            $subtotal = ($this->quantity * $unitValue) + $shipping;

            if ($this->quantity < 1 || min($unitValue, $shipping, $discount) < 0 || $discount > $subtotal) {
                throw ValidationException::withMessages(['quantity' => 'Confira a quantidade e os valores da compra.']);
            }

            $this->shipping_cost = Money::decimal($shipping);
            $this->discount = Money::decimal($discount);
            $this->total_value = Money::decimal($subtotal - $discount);

            if (! parent::save($options)) {
                return false;
            }

            if ($previous && $previous->item_id === $this->item_id) {
                $difference = $this->quantity - $previous->quantity;
                if ($difference < 0) {
                    self::removeStock($previous->item_id, -$difference);
                } elseif ($difference > 0) {
                    Item::whereKey($this->item_id)->increment('quantity', $difference);
                }
            } else {
                if ($previous) {
                    self::removeStock($previous->item_id, $previous->quantity);
                }
                Item::whereKey($this->item_id)->increment('quantity', $this->quantity);
            }

            ItemCost::recalculate($this->item_id);
            if ($previous && $previous->item_id !== $this->item_id) {
                ItemCost::recalculate($previous->item_id);
            }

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
            self::removeStock($previous->item_id, $previous->quantity);

            if (! parent::delete()) {
                Item::whereKey($previous->item_id)->increment('quantity', $previous->quantity);

                return false;
            }

            ItemCost::recalculate($previous->item_id);

            return true;
        });
    }

    private static function removeStock(int $itemId, int $quantity): void
    {
        $updated = Item::whereKey($itemId)->where('quantity', '>=', $quantity)->decrement('quantity', $quantity);

        if ($updated !== 1) {
            throw ValidationException::withMessages(['quantity' => 'Esta alteração deixaria o estoque negativo. Confira as vendas antes de alterar a compra.']);
        }
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
