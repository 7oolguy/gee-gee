<?php

namespace App\Console\Commands;

use App\Stock;
use Illuminate\Console\Command;

class CheckStockDrift extends Command
{
    protected $signature = 'stock:check {--fix : Reset each drifting item quantity to the sum of its movements}';

    protected $description = 'Compare items.quantity with the sum of stock movements and report drift';

    public function handle(): int
    {
        $drifting = Stock::drift();

        if ($drifting->isEmpty()) {
            $this->info('Estoque consistente: nenhuma divergência.');

            return self::SUCCESS;
        }

        $this->table(['Item', 'Nome', 'Quantidade', 'Soma das movimentações'], $drifting->map(fn ($item): array => [
            $item->id, $item->name, $item->quantity, (int) $item->movements_sum_quantity,
        ])->all());

        if (! $this->option('fix')) {
            $this->warn("{$drifting->count()} item(ns) com divergência. Use --fix para alinhar a quantidade ao histórico.");

            return self::FAILURE;
        }

        $drifting->each(fn ($item) => Stock::reconcile($item));
        $this->info("{$drifting->count()} item(ns) corrigido(s).");

        return self::SUCCESS;
    }
}
