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

    /**
     * Profit per item for the sales in the range, from each line's own net value and unit cost
     * (forLine), most profitable first.
     *
     * @return list<array{item_id: int, name: string, units: int, revenue: int, cost: int, profit: int, margin: float}>
     */
    public static function byItem(CarbonInterface $from, CarbonInterface $to): array
    {
        $lines = SaleItem::query()->with('item:id,name')
            ->whereHas('sale', fn ($query) => $query->whereDate('sold_at', '>=', $from->toDateString())->whereDate('sold_at', '<=', $to->toDateString()))
            ->get();

        return $lines->groupBy('item_id')->map(function (Collection $itemLines, int $itemId): array {
            $revenue = 0;
            $cost = 0;
            foreach ($itemLines as $line) {
                $figures = self::forLine($line);
                $revenue += $figures['revenue'];
                $cost += $figures['cost'];
            }

            return ['item_id' => $itemId, 'name' => (string) $itemLines->first()->item?->name, 'units' => (int) $itemLines->sum('quantity')] + self::figures($revenue, $cost);
        })->sortByDesc('profit')->values()->all();
    }

    /**
     * Running profit total at the end of each day of the range, keyed by day offset from $from
     * (0 = first day). Days without sales repeat the previous total.
     *
     * @return array<int, int>
     */
    public static function cumulativeDailyProfit(CarbonInterface $from, CarbonInterface $to): array
    {
        $byDay = [];
        foreach (self::salesBetween($from, $to) as $sale) {
            $day = (int) $from->copy()->startOfDay()->diffInDays($sale->sold_at->copy()->startOfDay());
            $byDay[$day] = ($byDay[$day] ?? 0) + self::forSale($sale)['profit'];
        }

        $running = 0;
        $series = [];
        $days = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay());
        for ($day = 0; $day <= $days; $day++) {
            $running += $byDay[$day] ?? 0;
            $series[$day] = $running;
        }

        return $series;
    }

    /** @return Collection<int, Sale> */
    public static function salesBetween(CarbonInterface $from, CarbonInterface $to)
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
