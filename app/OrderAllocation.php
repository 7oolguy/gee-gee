<?php

namespace App;

class OrderAllocation
{
    /**
     * Splits $total cents proportionally to $weights using largest remainder, so the shares sum exactly to $total.
     * Ties go to the earliest line; all-zero weights split evenly.
     *
     * @param  list<int>  $weights
     * @return list<int>
     */
    public static function split(int $total, array $weights): array
    {
        if ($weights === []) {
            return [];
        }

        $sum = array_sum($weights);

        if ($sum === 0) {
            $weights = array_fill(0, count($weights), 1);
            $sum = count($weights);
        }

        $shares = [];
        $remainders = [];

        foreach ($weights as $index => $weight) {
            $shares[$index] = intdiv($total * $weight, $sum);
            $remainders[$index] = ($total * $weight) % $sum;
        }

        $leftover = $total - array_sum($shares);
        $order = array_keys($remainders);
        usort($order, fn (int $a, int $b): int => [$remainders[$b], $a] <=> [$remainders[$a], $b]);

        foreach (array_slice($order, 0, max(0, $leftover)) as $index) {
            $shares[$index]++;
        }

        return $shares;
    }

    /**
     * Items subtotal in cents. Lines carry `quantity` and `unit_value` (decimal string or cents-ready value).
     *
     * @param  list<array{quantity?: int|string|null, unit_value?: string|int|float|null}>  $lines
     */
    public static function subtotal(array $lines): int
    {
        return array_sum(array_map(fn (array $line): int => (int) ($line['quantity'] ?? 0) * Money::cents($line['unit_value'] ?? null), $lines));
    }

    /**
     * Allocates header shipping and discount over the lines proportionally to each line subtotal.
     *
     * @param  list<array{quantity?: int|string|null, unit_value?: string|int|float|null}>  $lines
     * @return list<array{shipping_share: int, discount_share: int, total_value: int}>
     */
    public static function allocate(array $lines, int $shipping, int $discount): array
    {
        $subtotals = array_map(fn (array $line): int => (int) ($line['quantity'] ?? 0) * Money::cents($line['unit_value'] ?? null), $lines);
        $shipping = self::split($shipping, $subtotals);
        $discount = self::split($discount, $subtotals);

        return array_map(fn (int $index): array => [
            'shipping_share' => $shipping[$index],
            'discount_share' => $discount[$index],
            'total_value' => $subtotals[$index] + $shipping[$index] - $discount[$index],
        ], array_keys($subtotals));
    }

    /**
     * Order total in cents: items subtotal + shipping - discount, never below zero (for live form totals).
     *
     * @param  list<array{quantity?: int|string|null, unit_value?: string|int|float|null}>  $lines
     */
    public static function total(array $lines, string|int|float|null $shipping, string|int|float|null $discount): int
    {
        return max(0, self::subtotal($lines) + Money::cents($shipping) - Money::cents($discount));
    }
}
