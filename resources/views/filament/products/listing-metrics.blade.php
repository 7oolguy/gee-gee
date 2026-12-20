{{--
    Price, profit per unit and margin of one listing (Product::pricing(): one unit at the item's
    current average cost). Below the listing's target margin the figures turn amber and the
    suggested price for the target is shown.
--}}
@php
    use App\Money;

    $product = $getRecord();
    $pricing = $product->pricing();
    $isBelowTarget = $product->isBelowTargetMargin();
    $warning = 'Abaixo da meta de '.rtrim(rtrim(number_format((float) $product->target_margin, 2, ',', '.'), '0'), ',').'%'
        .($pricing['target_price'] !== null ? ' · sugerido '.Money::format($pricing['target_price']) : '');
    $profitTone = match (true) {
        $isBelowTarget => 'text-warning-700 dark:text-warning-400',
        $pricing['profit'] > 0 => 'text-success-700 dark:text-success-400',
        default => 'text-gray-950 dark:text-white',
    };
@endphp

<div class="gg-listing-metrics-wrap flex flex-col gap-3">
    <dl class="gg-listing-metrics grid grid-cols-3 gap-2 text-xs text-gray-600 dark:text-gray-400">
        <div>
            <dt>Preço</dt>
            <dd class="gg-listing-metric-value font-semibold tabular-nums text-gray-950 dark:text-white">{{ Money::format(Money::cents($product->sale_price)) }}</dd>
        </div>
        <div>
            <dt>Lucro/un.</dt>
            <dd @class(['gg-listing-metric-value font-semibold tabular-nums', $profitTone])>{{ Money::format($pricing['profit']) }}</dd>
        </div>
        <div>
            <dt>Margem</dt>
            <dd @class(['gg-listing-metric-value font-semibold tabular-nums', $isBelowTarget ? 'text-warning-700 dark:text-warning-400' : 'text-gray-950 dark:text-white'])>
                {{ $pricing['margin'] === null ? '—' : number_format($pricing['margin'], 0, ',', '.').'%' }}
            </dd>
        </div>
    </dl>

    @if ($isBelowTarget)
        <p class="gg-listing-warning flex items-center gap-2 text-xs font-semibold text-warning-700 dark:text-warning-400">
            <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="shrink-0"><path d="M12 3l10 18H2zM12 10v4M12 17h.01"/></svg>
            <span>
                {{ $warning }}
            </span>
        </p>
    @endif
</div>
