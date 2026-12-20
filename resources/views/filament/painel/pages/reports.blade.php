{{--
    "Relatórios" (design canvas): period controls, four figures, running profit vs the previous
    period, where each R$ 1 goes, and the items that made the most profit. Styles: forms/reports.css.
--}}
@php
    use App\Filament\Resources\Items\ItemResource;
    use App\Money;

    $totals = $this->totals();
    $chart = $this->chart();
    $items = $this->items();
    $money = fn (int $cents): string => ($cents < 0 ? '−' : '').Money::format(abs($cents));
    $percent = fn (float $value): string => number_format($value, 1, ',', '.').'%';
    $compact = fn (int $cents): string => 'R$ '.number_format($cents / 100 / ($cents >= 100000 ? 1000 : 1), $cents >= 100000 ? 1 : 0, ',', '.').($cents >= 100000 ? ' mil' : '');
    // Where each R$ 1 received goes: the pieces and what is left (a loss leaves nothing).
    $perReal = $totals['revenue'] > 0 ? [
        'pieces' => min(100, (int) round($totals['cost'] * 100 / $totals['revenue'])),
        'profit' => max(0, 100 - min(100, (int) round($totals['cost'] * 100 / $totals['revenue']))),
    ] : null;
    $canSeeItems = ItemResource::canAccess();
@endphp

<x-filament-panels::page>
    {{-- Period: presets or a custom range --}}
    <div class="gg-rep-tools">
        <nav class="gg-pos-tabs" aria-label="Período">
            @foreach ($this->periods() as $key => $label)
                <button type="button" wire:click="$set('period', '{{ $key }}')"
                    @class(['gg-pos-tab', 'gg-pos-tab-active' => $period === $key])
                    aria-pressed="{{ $period === $key ? 'true' : 'false' }}">{{ $label }}</button>
            @endforeach
        </nav>

        <div class="gg-rep-range">
            <label class="sr-only" for="gg-rep-from">De</label>
            <x-filament::input.wrapper>
                <x-filament::input id="gg-rep-from" type="date" wire:model.live="from" />
            </x-filament::input.wrapper>
            <span aria-hidden="true">–</span>
            <label class="sr-only" for="gg-rep-to">Até</label>
            <x-filament::input.wrapper>
                <x-filament::input id="gg-rep-to" type="date" wire:model.live="to" />
            </x-filament::input.wrapper>
        </div>
    </div>

    {{-- Figures --}}
    <div class="gg-rep-kpis">
        <div class="gg-rep-kpi">
            <span class="gg-rep-kpi-label">Receita</span>
            <span class="gg-rep-kpi-value">{{ $money($totals['revenue']) }}</span>
            <span class="gg-rep-kpi-note">{{ $totals['sales'] }} {{ $totals['sales'] === 1 ? 'venda' : 'vendas' }} · ticket médio {{ $money($totals['average']) }}</span>
        </div>
        <div class="gg-rep-kpi">
            <span class="gg-rep-kpi-label">Custo das peças</span>
            <span class="gg-rep-kpi-value">{{ $money($totals['cost']) }}</span>
            <span class="gg-rep-kpi-note">pelo custo médio na data da venda</span>
        </div>
        <div class="gg-rep-kpi">
            <span class="gg-rep-kpi-label">Descontos dados</span>
            <span class="gg-rep-kpi-value">{{ $money($totals['discounts']) }}</span>
            <span class="gg-rep-kpi-note">frete cobrado {{ $money($totals['shipping']) }} (entra na receita)</span>
        </div>
        <div class="gg-rep-kpi gg-rep-kpi-profit">
            <span class="gg-rep-kpi-label">Lucro</span>
            <span class="gg-rep-kpi-value">{{ $money($totals['profit']) }}</span>
            <span class="gg-rep-kpi-note">{{ $totals['revenue'] > 0 ? $percent($totals['margin']).' de margem' : 'sem vendas no período' }}</span>
        </div>
    </div>

    <div class="gg-rep-row">
        {{-- Running profit, this period vs the previous one --}}
        <section class="gg-rep-card gg-rep-chart" aria-labelledby="gg-rep-chart-title">
            <header class="gg-rep-card-head">
                <div>
                    <h2 id="gg-rep-chart-title" class="gg-rep-card-title">Lucro acumulado</h2>
                    <p class="gg-rep-card-sub">{{ $chart['currentLabel'] }} comparado a {{ $chart['previousLabel'] }}, dia a dia</p>
                </div>
                <div class="gg-rep-legend">
                    <span><i class="gg-rep-line-now" aria-hidden="true"></i>{{ $chart['currentLabel'] }}</span>
                    <span><i class="gg-rep-line-before" aria-hidden="true"></i>{{ $chart['previousLabel'] }}</span>
                </div>
            </header>

            <div class="gg-rep-plot">
                <div class="gg-rep-y" aria-hidden="true">
                    <span>{{ $compact($chart['max']) }}</span>
                    <span>{{ $compact(intdiv($chart['max'], 2)) }}</span>
                    <span>0</span>
                </div>
                <svg viewBox="0 0 600 240" preserveAspectRatio="none" class="gg-rep-svg" role="img"
                    aria-label="Lucro acumulado: {{ $money($totals['profit']) }} em {{ $chart['currentLabel'] }}">
                    <line x1="0" y1="120" x2="600" y2="120" class="gg-rep-grid" />
                    <polyline points="{{ $chart['previous'] }}" class="gg-rep-before" vector-effect="non-scaling-stroke" />
                    <polyline points="{{ $chart['current'] }}" class="gg-rep-now" vector-effect="non-scaling-stroke" />
                </svg>
            </div>
            <div class="gg-rep-x" aria-hidden="true">
                <span>1</span>
                {{-- Under the last point of the current line, not just centred --}}
                <strong class="gg-rep-x-now" style="left: {{ round($chart['todayIndex'] * 100 / $chart['days'], 2) }}%">{{ $chart['todayIndex'] + 1 }}{{ $period !== 'custom' ? ' · hoje' : '' }}</strong>
                <span>{{ $chart['days'] + 1 }}</span>
            </div>
        </section>

        {{-- Where each R$ 1 goes --}}
        <section class="gg-rep-card gg-rep-real" aria-labelledby="gg-rep-real-title">
            <h2 id="gg-rep-real-title" class="gg-rep-card-title">Para onde vai cada R$ 1</h2>
            <p class="gg-rep-card-sub">De tudo o que entrou no período</p>

            @if ($perReal)
                <div class="gg-rep-split" aria-hidden="true">
                    <span class="gg-rep-split-pieces" style="width: {{ $perReal['pieces'] }}%"></span>
                    <span class="gg-rep-split-profit" style="width: {{ $perReal['profit'] }}%"></span>
                </div>
                <div class="gg-rep-coins">
                    <div class="gg-rep-coin gg-rep-coin-pieces">Peças<strong>R$ {{ number_format($perReal['pieces'] / 100, 2, ',', '.') }}</strong></div>
                    <div class="gg-rep-coin gg-rep-coin-profit">Fica de lucro<strong>R$ {{ number_format($perReal['profit'] / 100, 2, ',', '.') }}</strong></div>
                </div>
                <p class="gg-rep-footnote">Embalagem e taxas não são registradas nas vendas, então não aparecem aqui.</p>
            @else
                <p class="gg-rep-empty">Sem vendas no período.</p>
            @endif
        </section>
    </div>

    {{-- Items that made the most profit --}}
    <section class="gg-rep-card gg-rep-items" aria-labelledby="gg-rep-items-title">
        <header class="gg-rep-card-head">
            <h2 id="gg-rep-items-title" class="gg-rep-card-title">Itens que mais deram lucro</h2>
            <nav class="gg-pos-tabs" aria-label="Ordenar">
                @foreach (['profit' => 'Lucro', 'margin' => 'Margem', 'units' => 'Unidades'] as $key => $label)
                    <button type="button" wire:click="$set('sort', '{{ $key }}')"
                        @class(['gg-pos-tab', 'gg-pos-tab-active' => $sort === $key])
                        aria-pressed="{{ $sort === $key ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </nav>
        </header>

        @if ($items === [])
            <p class="gg-rep-empty">Nenhum item vendido no período.</p>
        @else
            <div class="gg-rep-table-box">
                <table class="gg-rep-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th class="gg-r">Vendidas</th>
                            <th class="gg-r">Receita</th>
                            <th class="gg-r">Lucro</th>
                            <th>Participação no lucro</th>
                            <th class="gg-r">Margem</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr wire:key="item-{{ $item['item_id'] }}">
                                <td>
                                    @if ($canSeeItems)
                                        <a href="{{ ItemResource::getUrl('edit', ['record' => $item['item_id']]) }}">{{ $item['name'] }}</a>
                                    @else
                                        {{ $item['name'] }}
                                    @endif
                                </td>
                                <td class="gg-r">{{ $item['units'] }}</td>
                                <td class="gg-r">{{ $money($item['revenue']) }}</td>
                                <td @class(['gg-r', 'gg-up' => $item['profit'] >= 0, 'gg-down' => $item['profit'] < 0])>{{ $money($item['profit']) }}</td>
                                <td>
                                    <div class="gg-rep-share">
                                        <span class="gg-rep-hbar"><span @class(['gg-rep-hbar-low' => $this->marginColor($item['margin']) !== 'success']) style="width: {{ $item['bar'] }}%"></span></span>
                                        <span class="gg-rep-share-value">{{ number_format($item['share'], 0, ',', '.') }}%</span>
                                    </div>
                                </td>
                                <td class="gg-r">
                                    <x-filament::badge :color="$this->marginColor($item['margin'])">{{ number_format($item['margin'], 0, ',', '.') }}%</x-filament::badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-filament-panels::page>
