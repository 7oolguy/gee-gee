<?php

namespace App;

use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Profit figures in integer cents.
 *
 * Shipping decision: the sale form's shipping_cost is "frete cobrado do cliente", so it is money
 * received and part of revenue. Net revenue is therefore the sale's total_value
 * (sum of its lines + shipping_cost − discount). The seller's own freight cost is not recorded
 * anywhere, so it cannot be deducted.
 *
 * Profit per sale = net revenue − Σ line unit_cost × quantity. Margin is profit / revenue in percent
 * (0 when revenue is 0).
 */
class ProfitReport
{
    /** @return array{revenue: int, cost: int, profit: int, margin: float} */
    public static function forSale(Sale $sale): array
    {
        $cost = $sale->lines->sum(fn (SaleItem $line): int => Money::cents($line->unit_cost) * $line->quantity);

        return self::figures(Money::cents($sale->total_value), $cost);
    }

    /**
     * One sale line: its total_value already nets its allocated shipping and discount shares.
     *
     * @return array{revenue: int, cost: int, profit: int, margin: float}
     */
    public static function forLine(SaleItem $line): array
    {
        return self::figures(Money::cents($line->total_value), Money::cents($line->unit_cost) * $line->quantity);
    }

    /**
     * Totals of the sales whose sold_at falls in the range, both ends inclusive.
     *
     * @return array{revenue: int, cost: int, profit: int, margin: float}
     */
    public static function forPeriod(CarbonInterface $from, CarbonInterface $to): array
    {
        $revenue = 0;
        $cost = 0;
        foreach (self::salesBetween($from, $to) as $sale) {
            $figures = self::forSale($sale);
            $revenue += $figures['revenue'];
            $cost += $figures['cost'];
        }

        return self::figures($revenue, $cost);
    }

    /**
     * Per-sale figures for the range, keyed by sale id.
     *
     * @return array<int, array{revenue: int, cost: int, profit: int, margin: float}>
     */
    public static function bySale(CarbonInterface $from, CarbonInterface $to): array
    {
        return self::salesBetween($from, $to)->mapWithKeys(fn (Sale $sale): array => [$sale->id => self::forSale($sale)])->all();
    }

    /** @return Collection<int, Sale> */
    private static function salesBetween(CarbonInterface $from, CarbonInterface $to)
    {
        return Sale::with('lines')->whereDate('sold_at', '>=', $from->toDateString())->whereDate('sold_at', '<=', $to->toDateString())->orderBy('sold_at')->orderBy('id')->get();
    }

    /** @return array{revenue: int, cost: int, profit: int, margin: float} */
    private static function figures(int $revenue, int $cost): array
    {
        $profit = $revenue - $cost;

        return [
            'revenue' => $revenue, 'cost' => $cost, 'profit' => $profit,
            'margin' => $revenue > 0 ? round($profit * 100 / $revenue, 2) : 0.0,
        ];
    }
}
