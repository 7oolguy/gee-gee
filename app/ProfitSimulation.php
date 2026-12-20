<?php

namespace App;

class ProfitSimulation
{
    /**
     * @return array{revenue: int, purchase_cost: int, expenses: int, fees: int, profit: int, margin: ?float, break_even_price: ?int, target_price: ?int}
     */
    public static function calculate(
        int $unitCost,
        int $salePrice,
        int $quantity = 1,
        int $shippingCost = 0,
        int $packagingCost = 0,
        int $otherCost = 0,
        int $discount = 0,
        int $feeBasisPoints = 0,
        int $targetMarginBasisPoints = 0,
    ): array {
        $quantity = max(1, $quantity);
        $revenue = max(0, ($salePrice * $quantity) - $discount);
        $purchaseCost = $unitCost * $quantity;
        $expenses = $shippingCost + ($packagingCost * $quantity) + $otherCost;
        $fees = intdiv(($revenue * $feeBasisPoints) + 5000, 10000);
        $profit = $revenue - $purchaseCost - $expenses - $fees;
        $cost = $purchaseCost + $expenses;

        return [
            'revenue' => $revenue,
            'purchase_cost' => $purchaseCost,
            'expenses' => $expenses,
            'fees' => $fees,
            'profit' => $profit,
            'margin' => $revenue > 0 ? round(($profit / $revenue) * 100, 2) : null,
            'break_even_price' => self::priceForMargin($cost, $quantity, $discount, $feeBasisPoints, 0),
            'target_price' => self::priceForMargin($cost, $quantity, $discount, $feeBasisPoints, $targetMarginBasisPoints),
        ];
    }

    private static function priceForMargin(int $cost, int $quantity, int $discount, int $feeBasisPoints, int $marginBasisPoints): ?int
    {
        $denominator = 10000 - $feeBasisPoints - $marginBasisPoints;

        if ($denominator <= 0) {
            return null;
        }

        $requiredRevenue = intdiv(($cost * 10000) + $denominator - 1, $denominator);

        return intdiv($requiredRevenue + $discount + $quantity - 1, $quantity);
    }
}
