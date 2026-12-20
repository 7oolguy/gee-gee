<?php

namespace App\Models;

use Database\Factories\ItemImageFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ItemImage extends Model
{
    /** @use HasFactory<ItemImageFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'item_id',
        'name',
        'path',
        'size',
        'ext',
        'mime_type',
        'alt_text',
        'is_primary',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'item_id' => 'integer',
            'size' => 'integer',
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ItemImage $image): void {
            if ($image->path && Storage::disk('public')->exists($image->path)) {
                if (blank($image->name)) {
                    $image->name = basename($image->path);
                }
                if (blank($image->size)) {
                    $image->size = Storage::disk('public')->size($image->path);
                }
                if (blank($image->ext)) {
                    $image->ext = strtolower(pathinfo($image->path, PATHINFO_EXTENSION));
                }
                if (blank($image->mime_type)) {
                    $image->mime_type = Storage::disk('public')->mimeType($image->path) ?: null;
                }
            }
        });
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::make(
            get: fn (): string => Storage::disk('public')->url($this->path),
        );
    }
}
