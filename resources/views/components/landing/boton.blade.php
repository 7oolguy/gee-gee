{{-- A drawn pin-back button (the garland on the landing page). --}}
@props([
    'shape' => 'circle',
    'fill' => '#C77D78',
    'ink' => '#FFF9F5',
    'label' => '',
    'size' => 100,
])

@php
    $shadow = max(2, (int) round($size * 0.06));
    $fontSize = mb_strlen($label) > 5 ? 13 : (in_array($shape, ['flower', 'star']) ? 16 : 20);
    $textY = match ($shape) {
        'heart' => 50,
        'star' => 56,
        default => 51,
    };
@endphp

<svg viewBox="0 0 100 100" width="{{ $size }}" height="{{ $size }}" role="img" aria-label="Bóton {{ $label }}"
    style="display: block; overflow: visible; filter: drop-shadow(0 {{ $shadow }}px {{ (int) round($shadow * 1.2) }}px rgba(59,35,24,.28))">
    @switch($shape)
        @case('heart')
            <path d="M50 90C20 68 5 52 5 32A21 21 0 0 1 50 22A21 21 0 0 1 95 32C95 52 80 68 50 90Z" fill="{{ $fill }}" />
            <path d="M44 80C22 63 12 50 12 34A15 15 0 0 1 40 26" fill="none" stroke="#FFFFFF" stroke-opacity=".45" stroke-width="3" stroke-linecap="round" />
            @break
        @case('star')
            <polygon points="50,4 62,36 96,37 69,58 79,92 50,72 21,92 31,58 4,37 38,36" fill="{{ $fill }}" stroke="{{ $ink }}" stroke-width="2.5" stroke-linejoin="round" />
            @break
        @case('flower')
            <g fill="{{ $fill }}">
                @foreach ([[50, 20], [71, 29], [80, 50], [71, 71], [50, 80], [29, 71], [20, 50], [29, 29]] as [$cx, $cy])
                    <circle cx="{{ $cx }}" cy="{{ $cy }}" r="17" />
                @endforeach
                <circle cx="50" cy="50" r="30" />
            </g>
            <circle cx="50" cy="50" r="20" fill="#FFF9F5" />
            @break
        @case('oval')
            <ellipse cx="50" cy="50" rx="48" ry="34" fill="{{ $fill }}" />
            <ellipse cx="50" cy="50" rx="42" ry="28" fill="none" stroke="#FFFFFF" stroke-opacity=".35" stroke-width="3" />
            <ellipse cx="30" cy="30" rx="14" ry="6" fill="#FFFFFF" fill-opacity=".35" transform="rotate(-20 30 30)" />
            @break
        @default
            <circle cx="50" cy="50" r="46" fill="{{ $fill }}" />
            <circle cx="50" cy="50" r="40" fill="none" stroke="#FFFFFF" stroke-opacity=".35" stroke-width="3" />
            <ellipse cx="34" cy="24" rx="16" ry="8" fill="#FFFFFF" fill-opacity=".35" transform="rotate(-30 34 24)" />
    @endswitch
    <text x="50" y="{{ $textY }}" text-anchor="middle" dominant-baseline="middle" font-family="Fraunces, Georgia, serif" font-style="italic" font-weight="500" font-size="{{ $fontSize }}" fill="{{ $ink }}">{{ $label }}</text>
</svg>
