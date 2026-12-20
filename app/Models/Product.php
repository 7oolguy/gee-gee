<?php

namespace App\Models;

use App\Money;
use App\ProfitSimulation;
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

    /**
     * One unit sold at the listed price, costed at the item's current average cost plus this
     * listing's own packaging, shipping, other costs and fee (the same inputs the simulator saves).
     * Memoised per instance: the listing cards and tabs read it several times per record.
     *
     * @return array{revenue: int, purchase_cost: int, expenses: int, fees: int, profit: int, margin: ?float, break_even_price: ?int, target_price: ?int}
     */
    public function pricing(): array
    {
        return once(fn (): array => ProfitSimulation::calculate(
            unitCost: Money::cents($this->item?->average_cost),
            salePrice: Money::cents($this->sale_price),
            shippingCost: Money::cents($this->shipping_cost),
            packagingCost: Money::cents($this->packaging_cost),
            otherCost: Money::cents($this->other_cost),
            feeBasisPoints: Money::cents($this->fee_percent),
            targetMarginBasisPoints: Money::cents($this->target_margin),
        ));
    }

    /** Below the listing's own target margin; no revenue (price zero) never meets it. */
    public function isBelowTargetMargin(): bool
    {
        $margin = $this->pricing()['margin'];

        return $margin === null || $margin < (float) $this->target_margin;
    }
}
