@use('App\Support\Fmt')
<x-layouts.app title="Ligas">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Ligas</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Tablas de posiciones, resultados y tendencias de goles por liga.</p>
    </div>

    @if($items->isEmpty())
        <x-empty-state icon="trophy">Todavía no hay ligas. Descárgalas con <code>php artisan football:sync</code>.</x-empty-state>
    @else
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach($items as $item)
                @php $league = $item['league']; @endphp
                <a href="{{ route('leagues.show', $league) }}"
                   class="group rounded-xl border border-zinc-200 bg-white p-5 transition hover:border-zinc-300 hover:shadow-sm dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-zinc-700">
                    <div class="flex items-center gap-3">
                        @if($league->logo)
                            <img src="{{ $league->logo }}" alt="" class="size-10 object-contain dark:rounded-md dark:bg-white dark:p-1">
                        @else
                            <span class="inline-flex size-10 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800"><x-icon name="trophy" /></span>
                        @endif
                        <div class="flex-1">
                            <p class="font-medium group-hover:underline">{{ $league->name }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $league->country }} · Temporada {{ $league->season }}/{{ substr($league->season + 1, -2) }}</p>
                        </div>
                        <x-icon name="chevron-right" class="size-4 text-zinc-400" />
                    </div>
                    <div class="mt-4 grid grid-cols-3 gap-2">
                        <x-stat-tile label="Jugados" :value="$item['played'] . '/' . $item['matches']" />
                        <x-stat-tile label="Goles por partido" :value="Fmt::dec($item['avgGoals'], 2)" />
                        <x-stat-tile label="Líder" :value="$item['leader'] ? $item['leader']['team']->initials() : '—'" :hint="$item['leader'] ? $item['leader']['pts'] . ' pts' : null" />
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</x-layouts.app>
