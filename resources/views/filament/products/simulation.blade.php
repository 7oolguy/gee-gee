{{--
    Result of the price simulator (App\ProfitSimulation). Tailwind utilities keep it readable in every
    panel; the gg-sim-* classes get the canvas card look in /painel (resources/css/filament/painel/forms/pricing.css).
--}}
<div aria-live="polite" class="gg-sim space-y-4">
    @if ($message)
        <p class="gg-sim-message rounded-xl bg-gray-50 p-4 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-300">{{ $message }}</p>
    @elseif ($result)
        @php
            $outgoing = $result['purchase_cost'] + $result['expenses'] + $result['fees'];
            // Shares of whichever is larger, revenue or what goes out, so a loss never overflows the bar.
            $barTotal = max($result['revenue'], $outgoing, 1);
            $segments = [
                ['label' => 'Compra', 'value' => $result['purchase_cost'], 'class' => 'gg-sim-seg-cost bg-primary-600'],
                ['label' => 'Despesas', 'value' => $result['expenses'], 'class' => 'gg-sim-seg-expenses bg-primary-300'],
                ['label' => 'Taxas', 'value' => $result['fees'], 'class' => 'gg-sim-seg-fees bg-warning-500'],
                ['label' => 'Lucro', 'value' => max(0, $result['profit']), 'class' => 'gg-sim-seg-profit bg-success-600'],
            ];
            $marginTone = match (true) {
                $result['margin'] === null => 'muted',
                $result['profit'] < 0 => 'bad',
                $result['margin'] >= $targetMargin => 'ok',
                default => 'warn',
            };
        @endphp

        <section class="gg-sim-card overflow-hidden rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
            <header class="gg-sim-head bg-primary-900 p-5 text-white">
                <p class="gg-sim-head-label text-sm opacity-80">{{ $result['profit'] < 0 ? 'Prejuízo simulado' : 'Lucro simulado' }}</p>
                <p class="gg-sim-head-value mt-1 text-3xl font-semibold">{{ \App\Money::format($result['profit']) }}</p>
                <p @class([
                    'gg-sim-pill mt-3 inline-flex rounded-full px-3 py-1 text-xs font-semibold',
                    'gg-sim-pill-ok bg-success-100 text-success-800' => $marginTone === 'ok',
                    'gg-sim-pill-warn bg-warning-100 text-warning-800' => $marginTone === 'warn',
                    'gg-sim-pill-bad bg-danger-100 text-danger-800' => $marginTone === 'bad',
                    'gg-sim-pill-muted bg-white/15 text-white' => $marginTone === 'muted',
                ])>
                    @if ($result['margin'] === null)
                        Sem receita para calcular a margem
                    @else
                        {{ number_format($result['margin'], 1, ',', '.') }}% de margem · meta {{ number_format($targetMargin, 0, ',', '.') }}%
                    @endif
                </p>
            </header>

            <div class="gg-sim-body space-y-4 bg-white p-5 dark:bg-gray-900">
                <p class="text-sm text-gray-700 dark:text-gray-300">
                    Entram <strong class="text-gray-950 dark:text-white">{{ \App\Money::format($result['revenue']) }}</strong>
                    ({{ $quantity }} {{ $quantity === 1 ? 'unidade' : 'unidades' }}, já com o desconto) e saem
                    <strong class="text-gray-950 dark:text-white">{{ \App\Money::format($outgoing) }}</strong>.
                </p>

                <div class="gg-sim-bar flex h-3 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10" role="img" aria-label="Divisão do valor da venda entre compra, despesas, taxas e lucro">
                    @foreach ($segments as $segment)
                        <span class="{{ $segment['class'] }}" style="width: {{ round($segment['value'] * 100 / $barTotal, 2) }}%"></span>
                    @endforeach
                </div>

                <ul class="gg-sim-legend grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                    @foreach ($segments as $segment)
                        <li class="flex items-center gap-2">
                            <span class="{{ $segment['class'] }} size-2.5 shrink-0 rounded-full" aria-hidden="true"></span>
                            <span class="text-gray-600 dark:text-gray-400">{{ $segment['label'] }}</span>
                            <span class="ms-auto font-medium tabular-nums text-gray-950 dark:text-white">{{ \App\Money::format($segment['value']) }}</span>
                        </li>
                    @endforeach
                </ul>

                <p class="gg-sim-unit text-xs text-gray-600 dark:text-gray-400">Cada unidade custou {{ \App\Money::format($unitCost) }}, com o frete e o desconto da compra.</p>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
                    <div class="gg-sim-tile rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Empata (lucro zero)</p>
                        <p class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $result['break_even_price'] !== null ? \App\Money::format($result['break_even_price']) : 'Taxa muito alta' }}</p>
                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Preço mínimo por unidade.</p>
                    </div>
                    <div class="gg-sim-tile rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                        <p class="text-sm text-gray-600 dark:text-gray-400">Preço p/ {{ number_format($targetMargin, 0, ',', '.') }}% de lucro</p>
                        <p class="mt-1 text-lg font-semibold text-gray-950 dark:text-white">{{ $result['target_price'] !== null ? \App\Money::format($result['target_price']) : 'Reveja a taxa e o lucro desejado' }}</p>
                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ $result['target_price'] !== null ? 'Por unidade. Você decide se quer usar.' : 'A soma dos percentuais deve ser menor que 100%.' }}</p>
                    </div>
                </div>
            </div>
        </section>

        @if ($quantity > $stock)
            <p class="text-sm font-medium text-warning-700 dark:text-warning-400">Você está simulando {{ $quantity }} unidade(s), mas tem {{ $stock }} no estoque. A simulação é permitida; a venda dependerá de estoque disponível.</p>
        @else
            <p class="text-sm text-gray-600 dark:text-gray-400">Disponível no estoque: {{ $stock }} unidade(s).</p>
        @endif
        <p class="text-xs text-gray-600 dark:text-gray-400">Esta é uma estimativa com os custos informados. Inclua impostos e outras despesas nos campos acima, quando existirem. O simulador não registra vendas nem altera compras.</p>
    @endif
</div>
