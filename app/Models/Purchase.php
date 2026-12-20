<?php

namespace App\Models;

use App\Models\Concerns\HasOrderLines;
use Carbon\CarbonInterface;
use Database\Factories\PurchaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    /** @use HasFactory<PurchaseFactory> */
    use HasFactory, HasOrderLines;

    /** @var list<string> */
    protected $fillable = ['supplier', 'cnpj', 'url', 'shipping_cost', 'discount', 'total_value', 'purchased_at', 'notes'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'shipping_cost' => 'decimal:2', 'discount' => 'decimal:2',
            'total_value' => 'decimal:2', 'purchased_at' => 'date',
        ];
    }

    /** @return HasMany<PurchaseItem, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseItem::class)->orderBy('id');
    }

    protected function stockSign(): int
    {
        return 1;
    }

    protected function stockDate(): ?CarbonInterface
    {
        return $this->purchased_at;
    }

    protected function messages(): array
    {
        return [
            'lines' => 'Inclua ao menos um item na compra.',
            'values' => 'Confira a quantidade e os valores da compra.',
            'stock' => 'Esta alteração deixaria o estoque negativo. Confira as vendas antes de alterar a compra.',
            'edited' => 'Correção da compra',
            'deleted' => 'Compra excluída',
        ];
    }
}
