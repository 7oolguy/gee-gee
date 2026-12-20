<?php

namespace Tests\Feature;

use App\Models\Item;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SalesSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_stores_values_and_defaults_optional_charges_to_zero(): void
    {
        $item = Item::factory()->create();

        $saleId = DB::table('sales')->insertGetId([
            'item_id' => $item->id,
            'unit_value' => '49.90',
            'total_value' => '49.90',
            'sold_at' => '2026-10-22',
        ]);

        $this->assertDatabaseHas('sales', [
            'id' => $saleId,
            'item_id' => $item->id,
            'quantity' => 1,
            'unit_value' => '49.90',
            'shipping_cost' => '0.00',
            'discount' => '0.00',
            'total_value' => '49.90',
            'sold_at' => '2026-10-22',
            'customer_name' => null,
            'notes' => null,
        ]);
    }

    public function test_item_with_sales_cannot_be_deleted(): void
    {
        $item = Item::factory()->create();
        DB::table('sales')->insert([
            'item_id' => $item->id,
            'quantity' => 2,
            'unit_value' => '49.90',
            'shipping_cost' => '10.00',
            'discount' => '5.00',
            'total_value' => '104.80',
            'sold_at' => '2026-10-22',
        ]);

        $this->expectException(QueryException::class);

        $item->delete();
    }
}
