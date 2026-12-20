<?php

namespace App\Models;

use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    /** At or below this many units an active item counts as running low (sidebar badge, dashboard). */
    public const LOW_STOCK_THRESHOLD = 3;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'quantity',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'average_cost' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Item $item): void {
            if (blank($item->slug) && filled($item->name)) {
                $item->slug = Str::slug($item->name);
            }
        });
    }

    /**
     * Active items at or below LOW_STOCK_THRESHOLD, emptiest first.
     *
     * @param  Builder<Item>  $query
     */
    #[Scope]
    protected function lowStock(Builder $query): void
    {
        $query->where('is_active', true)->where('quantity', '<=', self::LOW_STOCK_THRESHOLD)->orderBy('quantity')->orderBy('name');
    }

    /**
     * @return HasMany<ItemImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ItemImage::class)->orderBy('sort_order');
    }

    /**
     * @return HasOne<ItemImage, $this>
     */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ItemImage::class)->ofMany([
            'is_primary' => 'max',
            'id' => 'min',
        ]);
    }

    /** @return HasMany<PurchaseItem, $this> */
    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    /** @return HasMany<SaleItem, $this> */
    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('occurred_at')->latest('id');
    }

    /** @return HasOne<Product, $this> */
    public function product(): HasOne
    {
        return $this->hasOne(Product::class);
    }
}
