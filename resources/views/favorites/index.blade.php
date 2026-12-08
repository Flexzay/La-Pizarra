<x-layouts.app title="Mis favoritos">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Mis favoritos</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Los equipos que sigues y sus partidos, en un solo lugar.</p>
    </div>

    @if($teams->isEmpty())
        <x-empty-state icon="star">
            <p class="font-medium text-zinc-700 dark:text-zinc-300">Todavía no sigues ningún equipo</p>
            <p class="mt-1">Toca la estrella <x-icon name="star" class="inline size-4 align-text-bottom" /> en la página de un equipo o de un partido.</p>
            <p class="mt-4 flex justify-center gap-3">
                <a href="{{ route('leagues.index') }}" class="font-medium text-emerald-600 hover:underline dark:text-emerald-400">Ver ligas</a>
                <a href="{{ route('search') }}" class="font-medium text-emerald-600 hover:underline dark:text-emerald-400">Buscar un equipo</a>
            </p>
        </x-empty-state>
    @else
        <h2 class="mb-3 text-sm font-semibold">Equipos que sigues ({{ $teams->count() }})</h2>
        <div class="mb-8 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($teams as $item)
                <div class="flex items-center gap-3 rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-900">
                    <a href="{{ route('teams.show', $item['team']) }}" class="flex flex-1 items-center gap-3 truncate">
                        <x-team-badge :team="$item['team']" />
                        <span class="truncate">
                            <span class="block truncate text-sm font-medium hover:underline">{{ $item['team']->name }}</span>
                            <x-form-badges :form="$item['form']->reverse()" class="mt-1" />
                        </span>
                    </a>
                    <x-favorite-button :team="$item['team']" />
                </div>
            @endforeach
        </div>

        <h2 class="mb-3 text-sm font-semibold">Próximos partidos</h2>
        @if($upcoming->isEmpty())
            <p class="mb-8 rounded-xl border border-dashed border-zinc-300 p-4 text-sm text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                No hay partidos próximos de tus equipos en los datos actuales.
            </p>
        @else
            <div class="mb-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($upcoming as $f)<x-match-card :fixture="$f" />@endforeach
            </div>
        @endif

        <h2 class="mb-3 text-sm font-semibold">Últimos resultados</h2>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($recent as $f)<x-match-card :fixture="$f" />@endforeach
        </div>
    @endif
</x-layouts.app>
