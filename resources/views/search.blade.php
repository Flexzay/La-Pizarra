<x-layouts.app title="Buscar">
    <h1 class="text-2xl font-semibold tracking-tight">Buscar</h1>

    <form method="GET" action="{{ route('search') }}" class="relative mt-4 mb-6" role="search">
        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-zinc-400" />
        <input type="search" name="q" value="{{ $q }}" placeholder="Escribe un equipo o una liga, por ejemplo Barcelona" autofocus
               class="h-12 w-full rounded-xl border border-zinc-200 bg-white pr-4 pl-12 placeholder:text-zinc-400 focus:border-emerald-500 focus:outline-none dark:border-zinc-800 dark:bg-zinc-900">
    </form>

    @if($q === '')
        <x-empty-state icon="search">Busca un equipo para ver su forma, sus partidos y sus estadísticas.</x-empty-state>
    @elseif($teams->isEmpty() && $leagues->isEmpty())
        <x-empty-state icon="search">No encontramos nada con «{{ $q }}».</x-empty-state>
    @else
        @if($leagues->isNotEmpty())
            <h2 class="mb-2 text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Ligas</h2>
            <div class="mb-6 grid gap-2 sm:grid-cols-2">
                @foreach($leagues as $league)
                    <a href="{{ route('leagues.show', $league) }}" class="flex items-center gap-3 rounded-xl border border-zinc-200 bg-white p-3 hover:border-zinc-300 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-zinc-700">
                        @if($league->logo)<img src="{{ $league->logo }}" alt="" class="size-8 object-contain dark:rounded dark:bg-white dark:p-0.5">@endif
                        <span class="flex-1 text-sm font-medium">{{ $league->name }}</span>
                        <span class="text-xs text-zinc-500">{{ $league->countryName() }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        @if($teams->isNotEmpty())
            <h2 class="mb-2 text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Equipos</h2>
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($teams as $team)
                    <a href="{{ route('teams.show', $team) }}" class="flex items-center gap-3 rounded-xl border border-zinc-200 bg-white p-3 hover:border-zinc-300 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-zinc-700">
                        <x-team-badge :team="$team" />
                        <span class="flex-1 text-sm font-medium">{{ $team->name }}</span>
                        <x-icon name="chevron-right" class="size-4 text-zinc-400" />
                    </a>
                @endforeach
            </div>
        @endif
    @endif
</x-layouts.app>
