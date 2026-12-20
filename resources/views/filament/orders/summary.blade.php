{{--
    Order summary card shared by the purchase and sale forms: Subtotal (pieces), + Frete,
    − Desconto and the total. Values arrive formatted from the form (null = not parseable yet).
    Tailwind utilities give it a card look in /admin; the gg-* hooks carry the /painel styling.
--}}
@php
    $dash = '—';
@endphp

<div class="gg-order-summary rounded-xl bg-gray-50 p-5 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10" aria-live="polite">
    <dl class="gg-order-summary-list grid gap-2 text-sm">
        <div class="flex items-center justify-between gap-4">
            <dt class="text-gray-500 dark:text-gray-400">
                Subtotal ({{ $pieces }} {{ $pieces === 1 ? 'peça' : 'peças' }})
            </dt>
            <dd class="tabular-nums">{{ $subtotal ?? $dash }}</dd>
        </div>

        <div class="flex items-center justify-between gap-4">
            <dt class="text-gray-500 dark:text-gray-400">+ Frete</dt>
            <dd class="tabular-nums">{{ $shipping ?? $dash }}</dd>
        </div>

        <div class="flex items-center justify-between gap-4">
            <dt class="text-gray-500 dark:text-gray-400">− Desconto</dt>
            <dd class="tabular-nums">{{ $discount ?? $dash }}</dd>
        </div>

        <div class="gg-order-summary-total mt-2 flex items-end justify-between gap-4 border-t border-gray-200 pt-3 dark:border-white/10">
            <dt class="font-medium">{{ $totalLabel }}</dt>
            <dd class="gg-order-summary-total-value text-2xl font-semibold tabular-nums">{{ $total ?? $dash }}</dd>
        </div>
    </dl>
</div>
