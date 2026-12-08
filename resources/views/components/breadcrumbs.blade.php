{{-- Uso: <x-breadcrumbs :items="[['Ligas', route('leagues.index')], ['Premier League', null]]" /> --}}
@props(['items'])
<nav aria-label="Ruta" {{ $attributes->class('mb-4 flex flex-wrap items-center gap-1 text-xs text-zinc-500 dark:text-zinc-400') }}>
    @foreach($items as $i => [$label, $url])
        @if($i > 0)
            <x-icon name="chevron-right" class="size-3.5 text-zinc-300 dark:text-zinc-600" />
        @endif
        @if($url)
            <a href="{{ $url }}" class="hover:text-zinc-900 dark:hover:text-zinc-100">{{ $label }}</a>
        @else
            <span class="text-zinc-700 dark:text-zinc-300">{{ $label }}</span>
        @endif
    @endforeach
</nav>
