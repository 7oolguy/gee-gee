<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'item_id', 'title', 'description', 'sale_price', 'packaging_cost',
        'shipping_cost', 'other_cost', 'fee_percent', 'target_margin', 'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'item_id' => 'integer',
            'sale_price' => 'decimal:2',
            'packaging_cost' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'other_cost' => 'decimal:2',
            'fee_percent' => 'decimal:2',
            'target_margin' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsToMany<ItemImage, $this> */
    public function images(): BelongsToMany
    {
        return $this->belongsToMany(ItemImage::class)->withTimestamps()->orderBy('sort_order')->orderBy('item_images.id');
    }
}
