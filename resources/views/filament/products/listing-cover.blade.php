{{-- Listing card cover: the listing's first photo (4:3), or a blush placeholder with its initial. --}}
@php
    $product = $getRecord();
    $cover = $product->images->first();
@endphp

<div class="gg-listing-cover -mt-4 aspect-[4/3] w-full overflow-hidden rounded-t-xl bg-gray-100 dark:bg-white/5">
    @if ($cover)
        <img src="{{ $cover->url }}" alt="{{ $cover->alt_text ?: $product->title }}" loading="lazy" class="h-full w-full object-cover">
    @else
        <div class="gg-listing-cover-empty flex h-full w-full items-center justify-center text-sm text-gray-500 dark:text-gray-400">
            Sem foto
        </div>
    @endif
</div>
