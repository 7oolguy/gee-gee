{{--
    Result of the price simulator (App\ProfitSimulation), read top-down like the sum itself:
    1. the ideal price for the goal (and the minimum to break even),
    2. a receipt for the price being tested: sale − pieces − expenses − fee = what is left.
    Tailwind utilities keep it readable in every panel; gg-sim-* classes get the canvas look in /painel
    (resources/css/filament/painel/forms/pricing.css).
--}}
@php
    use App\Money;

    // "−R$ 86,26" instead of "R$ -86,26".
    $money = fn (int $cents): string => ($cents < 0 ? '−' : '').Money::format(abs($cents));
    $percent = fn (float $value): string => number_format($value, $value == floor($value) ? 0 : 1, ',', '.').'%';
@endphp

<div aria-live="polite" class="gg-sim space-y-4">
    @if ($message)
        <p class="gg-sim-message rounded-xl bg-gray-50 p-4 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-300">{{ $message }}</p>
    @elseif ($result)
        @php
            $isLoss = $result['profit'] < 0;
            $tone = match (true) {
                ! $hasPrice || $result['margin'] === null => 'muted',
                $isLoss => 'bad',
                $result['margin'] >= $targetMargin => 'ok',
                default => 'warn',
            };
            $units = $quantity === 1 ? '1 unidade' : "{$quantity} unidades";
        @endphp

        <section class="gg-sim-card overflow-hidden rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
            {{-- 1. What to charge --}}
            <header class="gg-sim-head bg-primary-900 p-5 text-white">
                <p class="gg-sim-head-label text-sm opacity-80">Preço ideal para {{ $percent($targetMargin) }} de lucro</p>
                <p class="gg-sim-head-value mt-1 text-3xl font-semibold">
                    {{ $result['target_price'] !== null ? $money($result['target_price']) : '—' }}
                    @if ($result['target_price'] !== null)
                        <span class="gg-sim-head-unit text-sm font-normal opacity-80">por unidade</span>
                    @endif
                </p>
                <p class="gg-sim-head-note mt-2 text-sm opacity-80">
                    @if ($result['target_price'] === null)
                        Taxa + lucro desejado passam de 100%: reduza um dos dois.
                    @elseif ($result['break_even_price'] !== null)
                        Abaixo de {{ $money($result['break_even_price']) }} você tem prejuízo.
                    @endif
                </p>
            </header>

            {{-- 2. What is left at the tested price --}}
            <div class="gg-sim-body space-y-3 bg-white p-5 dark:bg-gray-900">
                @if (! $hasPrice)
                    <p class="gg-sim-empty text-sm text-gray-600 dark:text-gray-400">
                        Digite um preço em <strong>Teste um preço</strong> ou use o preço ideal para ver quanto sobra em cada pedido.
                    </p>
                @else
                    <p class="gg-sim-receipt-title text-sm font-semibold text-gray-950 dark:text-white">
                        Vendendo a {{ $money($price) }} · {{ $units }}
                    </p>

                    <dl class="gg-sim-receipt space-y-1.5 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-gray-600 dark:text-gray-400">Você recebe{{ $discount > 0 ? ' (com desconto)' : '' }}</dt>
                            <dd class="shrink-0 whitespace-nowrap font-medium tabular-nums text-gray-950 dark:text-white">{{ $money($result['revenue']) }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-gray-600 dark:text-gray-400">− Custo das peças <span class="gg-sim-hint text-xs">({{ $money($unitCost) }}/un.)</span></dt>
                            <dd class="shrink-0 whitespace-nowrap tabular-nums text-gray-950 dark:text-white">{{ $money(-$result['purchase_cost']) }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-gray-600 dark:text-gray-400">− Embalagem, frete e outras</dt>
                            <dd class="shrink-0 whitespace-nowrap tabular-nums text-gray-950 dark:text-white">{{ $money(-$result['expenses']) }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-gray-600 dark:text-gray-400">− Taxa ({{ $percent($feePercent) }})</dt>
                            <dd class="shrink-0 whitespace-nowrap tabular-nums text-gray-950 dark:text-white">{{ $money(-$result['fees']) }}</dd>
                        </div>
                        <div @class([
                            'gg-sim-total flex items-baseline justify-between gap-3 border-t border-gray-200 pt-2 dark:border-white/10',
                            'gg-sim-total-loss' => $isLoss,
                        ])>
                            <dt class="font-semibold text-gray-950 dark:text-white">{{ $isLoss ? 'Prejuízo' : 'Sobra de lucro' }}</dt>
                            <dd @class([
                                'gg-sim-total-value shrink-0 whitespace-nowrap text-lg font-semibold tabular-nums',
                                'text-danger-600 dark:text-danger-400' => $isLoss,
                                'text-success-700 dark:text-success-400' => ! $isLoss,
                            ])>{{ $money($result['profit']) }}</dd>
                        </div>
                    </dl>

                    <p @class([
                        'gg-sim-pill inline-flex rounded-full px-3 py-1 text-xs font-semibold',
                        'gg-sim-pill-ok bg-success-100 text-success-800' => $tone === 'ok',
                        'gg-sim-pill-warn bg-warning-100 text-warning-800' => $tone === 'warn',
                        'gg-sim-pill-bad bg-danger-100 text-danger-800' => $tone === 'bad',
                        'gg-sim-pill-muted bg-gray-100 text-gray-700' => $tone === 'muted',
                    ])>
                        @if ($result['margin'] === null)
                            Sem valor recebido para calcular a margem
                        @else
                            {{ $percent($result['margin']) }} de lucro ·
                            {{ match ($tone) { 'ok' => 'atingiu a meta', 'warn' => 'abaixo da meta de '.$percent($targetMargin), default => 'prejuízo' } }}
                        @endif
                    </p>
                @endif

                @if ($listingPrice !== null && $listingPrice > 0)
                    <p class="gg-sim-listing text-xs text-gray-600 dark:text-gray-400">Hoje no anúncio: {{ $money($listingPrice) }}</p>
                @endif
            </div>
        </section>

        @if ($quantity > $stock)
            <p class="text-sm font-medium text-warning-700 dark:text-warning-400">Você está testando {{ $units }}, mas tem {{ $stock }} no estoque.</p>
        @else
            <p class="text-xs text-gray-600 dark:text-gray-400">{{ $stock }} {{ $stock === 1 ? 'unidade' : 'unidades' }} no estoque. Isto é só uma simulação: não registra vendas nem muda compras.</p>
        @endif
    @endif
</div>
