<?php

namespace Tests\Unit;

use App\OrderAllocation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OrderAllocationTest extends TestCase
{
    /** @return array<string, array{int, list<int>, list<int>}> */
    public static function splits(): array
    {
        return [
            'even thirds give the extra cent to the first line' => [100, [1, 1, 1], [34, 33, 33]],
            'largest remainder wins over position' => [10, [1, 1, 2], [3, 2, 5]],
            'proportional exact' => [100, [1000, 3000], [25, 75]],
            'zero weights split evenly' => [5, [0, 0], [3, 2]],
            'zero total' => [0, [5, 7], [0, 0]],
            'single line takes everything' => [999, [123], [999]],
        ];
    }

    /**
     * @param  list<int>  $weights
     * @param  list<int>  $expected
     */
    #[DataProvider('splits')]
    public function test_split_is_exact_and_proportional(int $total, array $weights, array $expected): void
    {
        $shares = OrderAllocation::split($total, $weights);

        $this->assertSame($expected, $shares);
        $this->assertSame($total, array_sum($shares));
    }

    public function test_allocate_gives_each_line_its_total(): void
    {
        $lines = [['quantity' => 1, 'unit_value' => '10.00'], ['quantity' => 2, 'unit_value' => '10.00']];

        $allocated = OrderAllocation::allocate($lines, 1000, 100);

        $this->assertSame([['shipping_share' => 333, 'discount_share' => 33, 'total_value' => 1300], ['shipping_share' => 667, 'discount_share' => 67, 'total_value' => 2600]], $allocated);
        $this->assertSame(3900, OrderAllocation::total($lines, '10.00', '1.00'));
    }
}
