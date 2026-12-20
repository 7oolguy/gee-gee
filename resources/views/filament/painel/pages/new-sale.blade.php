@php
    use App\Filament\Resources\Sales\SaleResource;
    use App\Money;

    $ticket = $this->ticket();
    $selected = collect($this->lines)->map(fn (array $line): int => (int) $line['quantity']);
    $money = fn (?int $cents): string => $cents === null ? '—' : Money::format($cents);
@endphp

<x-filament-panels::page>
    <nav class="gg-pos-tabs" aria-label="Seção">
        <a href="{{ $this::getUrl() }}" class="gg-pos-tab gg-pos-tab-active" aria-current="page">Nova venda</a>
        <a href="#historico" class="gg-pos-tab">Histórico</a>
    </nav>

    <div class="gg-pos">
        {{-- Catalog: tap a tile to add one unit --}}
        <section class="gg-pos-catalog" aria-label="Catálogo">
            <div class="gg-pos-catalog-tools">
                <x-filament::input.wrapper class="gg-pos-search" prefix-icon="heroicon-m-magnifying-glass">
                    <x-filament::input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar item pelo nome" aria-label="Buscar item pelo nome" />
                </x-filament::input.wrapper>

                <x-filament::button
                    :color="$onlyInStock ? 'primary' : 'gray'"
                    :outlined="! $onlyInStock"
                    size="sm"
                    wire:click="$toggle('onlyInStock')"
                    aria-pressed="{{ $onlyInStock ? 'true' : 'false' }}"
                >
                    Só com estoque
                </x-filament::button>
            </div>

            <div class="gg-pos-tiles">
                @forelse ($this->catalog() as $item)
                    @php
                        $quantityInTicket = $selected[$item->id] ?? 0;
                        $photo = $this->photoUrl($item);
                        $price = $item->product?->sale_price;
                    @endphp

                    <button
                        type="button"
                        wire:key="tile-{{ $item->id }}"
                        wire:click="addItem({{ $item->id }})"
                        @class(['gg-pos-tile', 'gg-pos-tile-selected' => $quantityInTicket > 0, 'gg-pos-tile-empty' => $item->quantity < 1])
                        aria-label="Adicionar {{ $item->name }}"
                        @disabled($item->quantity < 1)
                    >
                        @if ($photo)
                            <img src="{{ $photo }}" alt="" class="gg-pos-tile-photo" loading="lazy" x-data x-on:error="$el.style.visibility = 'hidden'">
                        @else
                            <span class="gg-pos-tile-photo gg-pos-tile-slot" aria-hidden="true">
                                <x-filament::icon icon="heroicon-o-photo" class="gg-pos-tile-slot-icon" />
                            </span>
                        @endif

                        @if ($quantityInTicket > 0)
                            <span class="gg-pos-pick" aria-label="{{ $quantityInTicket }} no ticket">{{ $quantityInTicket }}</span>
                        @endif

                        <strong class="gg-pos-tile-name">{{ $item->name }}</strong>
                        <span class="gg-pos-tile-meta">
                            <span class="gg-pos-num">{{ $price !== null ? Money::format(Money::cents($price)) : 'sem preço' }}</span>
                            @if ($item->quantity < 1)
                                <span class="gg-pos-stock-out">sem estoque</span>
                            @elseif ($item->quantity === 1)
                                <span class="gg-pos-stock-last">última!</span>
                            @else
                                <span class="gg-pos-stock">{{ $item->quantity }} un.</span>
                            @endif
                        </span>
                    </button>
                @empty
                    <p class="gg-pos-empty">Nenhum item encontrado.</p>
                @endforelse
            </div>
        </section>

        {{-- Ticket --}}
        <section class="gg-pos-ticket" aria-label="Venda">
            <div class="gg-pos-ticket-block">
                <h2 class="gg-pos-ticket-title">Venda</h2>
                <div class="gg-pos-grid-2">
                    <label class="gg-pos-field">
                        <span>Cliente</span>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model.blur="customerName" maxlength="255" />
                        </x-filament::input.wrapper>
                    </label>
                    <label class="gg-pos-field">
                        <span>Data</span>
                        <x-filament::input.wrapper :valid="! $errors->has('soldAt')">
                            <x-filament::input type="date" wire:model.blur="soldAt" required />
                        </x-filament::input.wrapper>
                    </label>
                </div>
            </div>

            <div class="gg-pos-ticket-block">
                @forelse ($ticket['lines'] as $line)
                    <div class="gg-pos-line" wire:key="line-{{ $line['item']->id }}">
                        <div class="gg-pos-line-info">
                            <strong>{{ $line['item']->name }}</strong>
                            <span class="gg-pos-line-sub">
                                <label class="gg-pos-price">
                                    <span class="sr-only">Preço de {{ $line['item']->name }}</span>
                                    R$
                                    <input type="number" min="0" step="0.01" inputmode="decimal" class="gg-pos-price-input" wire:model.blur="lines.{{ $line['item']->id }}.unit_value">
                                </label>
                                · custo {{ Money::format($line['cost']) }}
                            </span>
                        </div>
                        <div class="gg-pos-line-end">
                            <span class="gg-pos-stepper">
                                <button type="button" wire:click="decrement({{ $line['item']->id }})" aria-label="Menos {{ $line['item']->name }}">−</button>
                                <span class="gg-pos-num" aria-live="polite">{{ $line['quantity'] }}</span>
                                <button type="button" wire:click="increment({{ $line['item']->id }})" aria-label="Mais {{ $line['item']->name }}">+</button>
                            </span>
                            <strong class="gg-pos-num gg-pos-line-total">{{ $money($line['total']) }}</strong>
                        </div>
                    </div>
                @empty
                    <p class="gg-pos-empty">Toque nos itens ao lado para montar a venda.</p>
                @endforelse
            </div>

            <div class="gg-pos-ticket-block">
                <div class="gg-pos-grid-2">
                    <label class="gg-pos-field">
                        <span>Frete cobrado</span>
                        <x-filament::input.wrapper prefix="R$">
                            <x-filament::input type="number" min="0" step="0.01" inputmode="decimal" wire:model.blur="shippingCost" />
                        </x-filament::input.wrapper>
                    </label>
                    <label class="gg-pos-field">
                        <span>Desconto</span>
                        <x-filament::input.wrapper prefix="R$">
                            <x-filament::input type="number" min="0" step="0.01" inputmode="decimal" wire:model.blur="discount" />
                        </x-filament::input.wrapper>
                    </label>
                </div>

                <div class="gg-pos-row">
                    <span class="gg-pos-muted">Subtotal · {{ $ticket['pieces'] }} {{ $ticket['pieces'] === 1 ? 'peça' : 'peças' }}</span>
                    <span class="gg-pos-num">{{ $money($ticket['subtotal']) }}</span>
                </div>
                <div class="gg-pos-row">
                    <strong>Total a receber</strong>
                    <strong class="gg-pos-num gg-pos-total">{{ $money($ticket['total']) }}</strong>
                </div>
            </div>

            @if ($ticket['lines'] !== [] && $ticket['profit'] !== null)
                <div @class(['gg-pos-profit', 'gg-pos-profit-loss' => $ticket['profit'] < 0])>
                    <strong>{{ $ticket['profit'] < 0 ? 'Prejuízo desta venda' : 'Lucro desta venda' }}</strong>
                    <strong class="gg-pos-num gg-pos-profit-value">{{ Money::format($ticket['profit']) }}</strong>
                    <span>Total a receber − custo médio das peças ({{ Money::format($ticket['cost']) }})</span>
                    <x-filament::badge :color="$this->marginColor($ticket['margin'])">
                        {{ number_format($ticket['margin'], 0, ',', '.') }}% margem
                    </x-filament::badge>
                </div>
            @endif

            <div class="gg-pos-ticket-block gg-pos-actions">
                <x-filament::button wire:click="conclude" wire:loading.attr="disabled" wire:target="conclude" :disabled="$ticket['lines'] === []" class="gg-pos-conclude">
                    Concluir venda
                </x-filament::button>
            </div>
        </section>
    </div>

    {{-- History as on the canvas: heading with period pills, then the shared sales table --}}
    <section id="historico" class="gg-pos-history" aria-labelledby="gg-pos-history-heading">
        <div class="gg-pos-history-head">
            <h2 id="gg-pos-history-heading" class="gg-pos-history-title">Histórico</h2>

            <nav class="gg-pos-tabs" aria-label="Período">
                @foreach ($this->periods() as $key => $label)
                    <button
                        type="button"
                        wire:click="$set('period', '{{ $key }}')"
                        @class(['gg-pos-tab', 'gg-pos-tab-active' => $period === $key])
                        aria-pressed="{{ $period === $key ? 'true' : 'false' }}"
                    >{{ $label }}</button>
                @endforeach
            </nav>
        </div>

        {{ $this->table }}
    </section>
</x-filament-panels::page>
