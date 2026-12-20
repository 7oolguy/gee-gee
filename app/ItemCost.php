<?php

namespace App;

use App\Models\Item;
use App\Models\PurchaseItem;
use App\Models\SaleItem;

/**
 * Weighted-average cost of one item, always rebuilt by replaying its history.
 *
 * A running average updated only on insert breaks when a purchase or sale is edited, deleted or
 * back-dated, so after any change the whole history of the affected item is replayed.
 *
 * Ordering rule: events are sorted by date, then purchases before sales on the same date (stock
 * bought on a day is available to that day's sales), then by id. The landed unit cost of a
 * purchase is its total_value / quantity (shipping included, discount subtracted).
 *
 * Each sale snapshots round(pool cost / pool quantity) in cents as unit_cost and removes
 * proportionally from the pool. A sale that exceeds the replayed pool (stock that never had a
 * purchase, or sold before any purchase) is costed at the last known average, initially 0.
 * The cost of a sale is unit_cost × quantity, so it is already rounded to whole cents.
 */
class ItemCost
{
    /**
     * Pure replay over plain rows, independent of Eloquent so it can be fed from line items later.
     *
     * @param  list<array{date: string, id: int, quantity: int, total: int}>  $purchases  total in cents
     * @param  list<array{date: string, id: int, quantity: int}>  $sales
     * @return array{average_cost: int, sale_costs: array<int, int>} cents; sale_costs is unit cost by sale line id
     */
    public static function replay(array $purchases, array $sales): array
    {
        $events = [];
        foreach ($purchases as $row) {
            $events[] = [$row['date'], 0, $row['id'], $row];
        }
        foreach ($sales as $row) {
            $events[] = [$row['date'], 1, $row['id'], $row];
        }
        usort($events, fn (array $a, array $b): int => array_slice($a, 0, 3) <=> array_slice($b, 0, 3));

        $quantity = 0;
        $cost = 0;
        $average = 0;
        $saleCosts = [];

        foreach ($events as [, $kind, $id, $row]) {
            if ($kind === 0) {
                $quantity += $row['quantity'];
                $cost += $row['total'];
            } else {
                $saleCosts[$id] = $quantity > 0 ? self::divide($cost, $quantity) : $average;
                $taken = min($row['quantity'], $quantity);
                $cost -= $quantity > 0 ? self::divide($cost * $taken, $quantity) : 0;
                $quantity -= $taken;
            }

            if ($quantity > 0) {
                $average = self::divide($cost, $quantity);
            }
        }

        return ['average_cost' => $average, 'sale_costs' => $saleCosts];
    }

    /**
     * Replays one item from its order lines and stores average_cost plus every sale line's unit_cost.
     * A purchase line's landed total already holds its allocated shipping and discount shares.
     * Call inside the changing transaction.
     */
    public static function recalculate(int $itemId): void
    {
        $purchases = PurchaseItem::query()->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->where('purchase_items.item_id', $itemId)
            ->get(['purchase_items.id', 'purchase_items.quantity', 'purchase_items.total_value', 'purchases.purchased_at'])
            ->map(fn (PurchaseItem $line): array => [
                'date' => substr((string) $line->purchased_at, 0, 10), 'id' => $line->id,
                'quantity' => $line->quantity, 'total' => Money::cents($line->total_value),
            ])->all();
        $sales = SaleItem::query()->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sale_items.item_id', $itemId)
            ->get(['sale_items.id', 'sale_items.quantity', 'sales.sold_at'])
            ->map(fn (SaleItem $line): array => ['date' => substr((string) $line->sold_at, 0, 10), 'id' => $line->id, 'quantity' => $line->quantity])->all();

        $result = self::replay($purchases, $sales);

        Item::whereKey($itemId)->update(['average_cost' => Money::decimal($result['average_cost'])]);
        foreach ($result['sale_costs'] as $lineId => $cents) {
            SaleItem::whereKey($lineId)->update(['unit_cost' => Money::decimal($cents)]);
        }
    }

    /** Integer division rounded half up, for non-negative cents. */
    private static function divide(int $numerator, int $denominator): int
    {
        return intdiv(2 * $numerator + $denominator, 2 * $denominator);
    }
}
