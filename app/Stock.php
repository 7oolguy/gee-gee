<?php

namespace App;

use App\Models\Item;
use App\Models\StockMovement;
use App\Models\StockMovementType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place that changes items.quantity: every change writes a StockMovement in the same
 * transaction and never lets the counter go negative. Edits and deletes of a purchase/sale
 * post compensating movements; ledger rows are never updated or deleted (they survive the
 * deletion of their source, which then shows as "excluída").
 */
class Stock
{
    /**
     * Apply a signed change to an item's stock and record it. $occurredAt is the business date
     * (purchase or sale date); manual adjustments default to now.
     *
     * @throws ValidationException when the change would leave the stock negative
     */
    public static function move(
        Item|int $item,
        int $quantity,
        StockMovementType $type,
        ?Model $source = null,
        ?string $reason = null,
        string $negativeMessage = 'Quantidade indisponível no estoque.',
        ?CarbonInterface $occurredAt = null,
    ): ?StockMovement {
        if ($quantity === 0) {
            return null;
        }

        $itemId = $item instanceof Item ? $item->getKey() : $item;

        return DB::transaction(function () use ($item, $itemId, $quantity, $type, $source, $reason, $negativeMessage, $occurredAt): StockMovement {
            $query = Item::whereKey($itemId);
            $updated = $quantity > 0
                ? $query->increment('quantity', $quantity)
                : $query->where('quantity', '>=', -$quantity)->decrement('quantity', -$quantity);

            if ($updated !== 1) {
                throw ValidationException::withMessages(['quantity' => $negativeMessage]);
            }

            if ($item instanceof Item) {
                $item->refresh();
            }

            return StockMovement::create([
                'item_id' => $itemId,
                'quantity' => $quantity,
                'type' => $type,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'reason' => $reason,
                'occurred_at' => $occurredAt ?? now(),
            ]);
        });
    }

    /**
     * Manual correction (physical count, loss, initial stock...). The reason is mandatory.
     *
     * @throws ValidationException
     */
    public static function adjust(Item $item, int $delta, string $reason): ?StockMovement
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Informe o motivo do ajuste.']);
        }

        return self::move($item, $delta, StockMovementType::Adjustment, null, $reason, 'O ajuste deixaria o estoque negativo.');
    }

    /**
     * Manual correction expressed as the new absolute quantity.
     *
     * @throws ValidationException
     */
    public static function adjustTo(Item $item, int $quantity, string $reason): ?StockMovement
    {
        return DB::transaction(fn (): ?StockMovement => self::adjust($item, $quantity - (int) $item->refresh()->quantity, $reason));
    }

    /**
     * Items whose counter differs from the sum of their movements.
     *
     * @return Collection<int, Item> each with a `movements_sum_quantity` attribute
     */
    public static function drift(): Collection
    {
        return Item::query()->withSum('movements', 'quantity')->orderBy('id')->get()
            ->filter(fn (Item $item): bool => $item->quantity !== (int) $item->movements_sum_quantity)
            ->values();
    }

    /**
     * Treat the ledger as the truth: reset the counter to the sum of the item's movements.
     */
    public static function reconcile(Item $item): void
    {
        $item->forceFill(['quantity' => (int) $item->movements()->sum('quantity')])->save();
    }
}
