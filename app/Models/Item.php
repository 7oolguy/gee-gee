<?php

namespace App\Models;

use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'quantity',
        'unit_value',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_value' => 'decimal:2',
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

    /**
     * @return HasMany<Purchase, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class)->latest('purchased_at');
    }

    /** @return HasMany<Sells, $this> */
    public function sales(): HasMany
    {
        return $this->hasMany(Sells::class)->latest('sold_at');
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
