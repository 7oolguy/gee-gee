@if ($images->isNotEmpty())
    <div class="flex flex-wrap gap-4" aria-label="Fotos selecionadas para o anúncio">
        @foreach ($images as $image)
            <figure class="w-32">
                <img src="{{ $image->url }}" alt="{{ $image->alt_text ?: 'Foto do anúncio' }}" class="aspect-square w-full rounded-xl object-cover ring-1 ring-gray-950/10 dark:ring-white/10">
                <figcaption class="mt-2 text-center text-xs text-gray-600 dark:text-gray-400">{{ $loop->first ? 'Capa do anúncio' : 'Foto '.$loop->iteration }}</figcaption>
            </figure>
        @endforeach
    </div>
@else
    <p class="text-sm text-gray-600 dark:text-gray-400">As fotos selecionadas aparecerão aqui. Para enviar novas fotos, abra o cadastro do item no Inventário.</p>
@endif
