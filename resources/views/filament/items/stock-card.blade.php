{{--
    "Em estoque agora" beside the item form. Colours come from --gg-stock-* variables with Filament
    gray fallbacks, so /admin shows a plain card and /painel (forms/item.css) turns it dark brown.
--}}
<div class="gg-stock-card rounded-xl p-6 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 bg-[var(--gg-stock-bg,var(--color-white))] dark:bg-[var(--gg-stock-bg,var(--color-gray-900))] text-[color:var(--gg-stock-fg,var(--color-gray-950))] dark:text-[color:var(--gg-stock-fg,var(--color-white))]">
    <div class="flex items-start justify-between gap-3">
        <span class="gg-stock-card-label text-sm font-medium text-[color:var(--gg-stock-muted,var(--color-gray-500))]">Em estoque agora</span>

        @if ($isLow)
            <x-filament::badge color="danger">Repor já</x-filament::badge>
        @endif
    </div>

    <p class="gg-stock-card-qty mt-2 text-5xl leading-none tabular-nums">
        {{ number_format($quantity, 0, ',', '.') }}
        <span class="gg-stock-card-unit text-base text-[color:var(--gg-stock-muted,var(--color-gray-500))]">{{ $quantity === 1 ? 'unidade' : 'unidades' }}</span>
    </p>

    <dl class="mt-6 grid grid-cols-2 gap-4 border-t pt-4 border-[color:var(--gg-stock-line,var(--color-gray-200))] dark:border-[color:var(--gg-stock-line,var(--color-white)/10)]">
        <div>
            <dt class="text-xs text-[color:var(--gg-stock-muted,var(--color-gray-500))]">Custo médio</dt>
            <dd class="mt-1 font-semibold tabular-nums">{{ $averageCost }}</dd>
        </div>
        <div>
            <dt class="text-xs text-[color:var(--gg-stock-muted,var(--color-gray-500))]">Valor em estoque</dt>
            <dd class="mt-1 font-semibold tabular-nums">{{ $stockValue }}</dd>
        </div>
    </dl>

    <p class="mt-4 text-xs text-[color:var(--gg-stock-muted,var(--color-gray-500))]">
        Compras e vendas movimentam o estoque sozinhas. Para contagem, perda ou brinde, use "Ajustar estoque"; o histórico fica em Movimentações.
    </p>
</div>
