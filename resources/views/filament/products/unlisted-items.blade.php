{{-- "Itens sem anúncio": stock items with no listing yet, each a shortcut to a prefilled create form. --}}
@php
    use App\Filament\Resources\Products\ProductResource;
@endphp

@if ($total > 0)
    <section class="gg-unlisted mt-6 flex flex-col gap-4 rounded-xl border border-dashed border-gray-300 bg-gray-100 p-6 dark:border-white/10 dark:bg-white/5" aria-labelledby="gg-unlisted-heading">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-col gap-1">
                <h2 id="gg-unlisted-heading" class="gg-unlisted-heading text-lg font-semibold text-gray-950 dark:text-white">Itens sem anúncio</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400">Estão no estoque, mas ainda não aparecem na vitrine.</p>
            </div>
            @if ($total > $items->count())
                <x-filament::link :href="$itemsUrl" size="sm">Ver os {{ $total }} itens</x-filament::link>
            @endif
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach ($items as $item)
                <a href="{{ ProductResource::getUrl('create', ['item' => $item->id]) }}" class="gg-unlisted-chip rounded-full bg-white px-4 py-2 text-sm font-semibold text-gray-950 ring-1 ring-gray-950/10 hover:ring-gray-950/20 dark:bg-white/5 dark:text-white dark:ring-white/10">
                    {{ $item->name }} · anunciar
                </a>
            @endforeach
        </div>
    </section>
@endif
