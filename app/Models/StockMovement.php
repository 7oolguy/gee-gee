<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Append-only ledger row: a signed change to one item's stock. Write only through App\Stock.
 */
class StockMovement extends Model
{
    /** @var list<string> */
    protected $fillable = ['item_id', 'quantity', 'type', 'source_type', 'source_id', 'reason', 'occurred_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'item_id' => 'integer',
            'quantity' => 'integer',
            'type' => StockMovementType::class,
            'occurred_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * The record that caused the movement. Null when it was deleted: the movement outlives it.
     *
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /** Human label for the source ("Compra #3"), flagged when the source no longer exists. */
    public function getSourceLabel(): ?string
    {
        if ($this->source_type === null) {
            return null;
        }

        $label = match ($this->source_type) {
            'purchase' => 'Compra',
            'sale' => 'Venda',
            default => class_basename($this->source_type),
        };

        return "{$label} #{$this->source_id}".($this->source === null ? ' (excluída)' : '');
    }
}
