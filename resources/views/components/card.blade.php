{{-- Contenedor base de cada bloque. Uso: <x-card title="Título" subtitle="..." id="ancla">...</x-card> --}}
@props(['title' => null, 'subtitle' => null, 'padded' => true])
<section {{ $attributes->class([
    'scroll-mt-32 rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900',
    'p-5' => $padded,
]) }}>
    @if($title)
        <header @class(['mb-4 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1', 'px-5 pt-5' => ! $padded])>
            <h2 class="text-sm font-semibold">{{ $title }}</h2>
            @if($subtitle)
                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $subtitle }}</p>
            @endif
        </header>
    @endif
    {{ $slot }}
</section>
