<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    /** @var list<string> */
    protected $fillable = ['item_id', 'quantity', 'unit_value', 'shipping_share', 'discount_share', 'total_value'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'item_id' => 'integer', 'quantity' => 'integer', 'unit_value' => 'decimal:2',
            'shipping_share' => 'decimal:2', 'discount_share' => 'decimal:2', 'total_value' => 'decimal:2',
            'unit_cost' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
