{{--
    Beside "Lucro que você quer" (ProductForm::goalValue): what the goal is worth in reais at the
    ideal price. Tailwind keeps it readable in /admin; gg-goal-* gets the canvas look in /painel.
--}}
<div class="gg-goal flex h-full flex-col justify-center rounded-xl bg-gray-50 p-4 dark:bg-white/5" aria-live="polite">
    @if ($profit !== null && $price !== null)
        <p class="gg-goal-label text-sm text-gray-600 dark:text-gray-400">{{ $goal }} da venda =</p>
        <p class="gg-goal-value text-3xl font-semibold tabular-nums text-success-700 dark:text-success-400">{{ \App\Money::format($profit) }}</p>
        <p class="gg-goal-note text-xs text-gray-600 dark:text-gray-400">de lucro {{ $per }}, vendendo a {{ \App\Money::format($price) }}</p>
    @else
        <p class="gg-goal-label text-sm text-gray-600 dark:text-gray-400">Ex.: 30% de uma venda de R$ 100</p>
        <p class="gg-goal-value text-3xl font-semibold tabular-nums text-success-700 dark:text-success-400">R$ 30,00</p>
        <p class="gg-goal-note text-xs text-gray-600 dark:text-gray-400">de lucro. Informe o custo para ver o seu valor.</p>
    @endif
</div>
