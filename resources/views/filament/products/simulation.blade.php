<div aria-live="polite" class="space-y-5">
    @if ($message)
        <p class="rounded-xl bg-gray-50 p-4 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-300">{{ $message }}</p>
    @elseif ($result)
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div class="rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                <p class="text-sm text-gray-600 dark:text-gray-400">Cada unidade custou</p>
                <p class="mt-1 text-xl font-semibold text-gray-950 dark:text-white">{{ \App\Money::format($unitCost) }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Inclui o frete e o desconto da compra.</p>
            </div>
            <div class="rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                <p class="text-sm text-gray-600 dark:text-gray-400">Vai entrar neste pedido</p>
                <p class="mt-1 text-xl font-semibold text-gray-950 dark:text-white">{{ \App\Money::format($result['revenue']) }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Venda de {{ $quantity }} unidade(s), já com o desconto.</p>
            </div>
            <div class="rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                <p class="text-sm text-gray-600 dark:text-gray-400">Vai sair neste pedido</p>
                <p class="mt-1 text-xl font-semibold text-gray-950 dark:text-white">{{ \App\Money::format($result['purchase_cost'] + $result['expenses'] + $result['fees']) }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Compra {{ \App\Money::format($result['purchase_cost']) }} · despesas {{ \App\Money::format($result['expenses']) }} · taxas {{ \App\Money::format($result['fees']) }}</p>
            </div>
            <div @class(['rounded-xl p-4 ring-1', 'bg-success-50 ring-success-200 dark:bg-success-500/10 dark:ring-success-500/30' => $result['profit'] >= 0, 'bg-danger-50 ring-danger-200 dark:bg-danger-500/10 dark:ring-danger-500/30' => $result['profit'] < 0])>
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ $result['profit'] < 0 ? 'Prejuízo estimado' : 'O que sobra de lucro' }}</p>
                <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ \App\Money::format($result['profit']) }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ $result['margin'] !== null ? number_format($result['margin'], 2, ',', '.').'% do valor da venda' : 'Sem receita para calcular a margem' }}</p>
            </div>
            <div class="rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                <p class="text-sm text-gray-600 dark:text-gray-400">Para não ter prejuízo</p>
                <p class="mt-1 text-xl font-semibold text-gray-950 dark:text-white">{{ $result['break_even_price'] !== null ? \App\Money::format($result['break_even_price']) : 'Taxa muito alta' }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Preço mínimo por unidade neste cenário.</p>
            </div>
            <div class="rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                <p class="text-sm text-gray-600 dark:text-gray-400">Preço sugerido para o lucro desejado</p>
                <p class="mt-1 text-xl font-semibold text-gray-950 dark:text-white">{{ $result['target_price'] !== null ? \App\Money::format($result['target_price']) : 'Reveja a taxa e o lucro desejado' }}</p>
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ $result['target_price'] !== null ? 'Por unidade. Você decide se quer usar este preço.' : 'A soma dos percentuais deve ser menor que 100%.' }}</p>
            </div>
        </div>
        @if ($quantity > $stock)
            <p class="text-sm font-medium text-warning-700 dark:text-warning-400">Você está simulando {{ $quantity }} unidade(s), mas tem {{ $stock }} no estoque. A simulação é permitida; a venda dependerá de estoque disponível.</p>
        @else
            <p class="text-sm text-gray-600 dark:text-gray-400">Disponível no estoque: {{ $stock }} unidade(s).</p>
        @endif
        <p class="text-xs text-gray-600 dark:text-gray-400">Esta é uma estimativa com os custos informados. Inclua impostos e outras despesas nos campos acima, quando existirem. O simulador não registra vendas nem altera compras.</p>
    @endif
</div>
