<?php

namespace App\Models;

use App\Models\Concerns\HasOrderLines;
use Carbon\CarbonInterface;
use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use HasFactory, HasOrderLines;

    /** @var list<string> */
    protected $fillable = ['customer_name', 'sold_at', 'shipping_cost', 'discount', 'total_value', 'notes'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'shipping_cost' => 'decimal:2', 'discount' => 'decimal:2',
            'total_value' => 'decimal:2', 'sold_at' => 'date',
        ];
    }

    /** @return HasMany<SaleItem, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(SaleItem::class)->orderBy('id');
    }

    protected function stockSign(): int
    {
        return -1;
    }

    protected function stockDate(): ?CarbonInterface
    {
        return $this->sold_at;
    }

    protected function messages(): array
    {
        return [
            'lines' => 'Inclua ao menos um item na venda.',
            'values' => 'Os valores devem ser positivos e o desconto não pode superar o total.',
            'stock' => 'Quantidade indisponível no estoque.',
            'edited' => 'Correção da venda',
            'deleted' => 'Venda excluída',
        ];
    }
}
