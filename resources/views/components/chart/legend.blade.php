{{-- Leyenda de una gráfica. items: [['Texto', 'clases del color'], ...]; usa 'line' en las clases para dibujar una raya --}}
@props(['items' => []])
<ul {{ $attributes->class('flex flex-wrap gap-x-4 gap-y-1 text-xs text-zinc-600 dark:text-zinc-400') }}>
    @foreach($items as [$label, $swatch])
        <li class="flex items-center gap-1.5">
            @if(str_contains($swatch, 'line'))
                <span class="h-0.5 w-3.5 rounded-full {{ str_replace('line', '', $swatch) }}"></span>
            @else
                <span class="size-2.5 rounded-sm {{ $swatch }}"></span>
            @endif
            {{ $label }}
        </li>
    @endforeach
</ul>
