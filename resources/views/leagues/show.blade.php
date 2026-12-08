@use('App\Support\Fmt')
<x-layouts.app :title="$league->name">
    <x-breadcrumbs :items="[['Ligas', route('leagues.index')], [$league->name, null]]" />

    <div class="mb-6 flex items-center gap-4">
        @if($league->logo)
            <img src="{{ $league->logo }}" alt="" class="size-14 object-contain dark:rounded-lg dark:bg-white dark:p-1.5">
        @endif
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $league->name }}</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $league->countryName() }} · Temporada {{ $league->seasonLabel() }}</p>
        </div>
        <a href="{{ route('fixtures.index', ['liga' => $league->id]) }}"
           class="ml-auto hidden h-9 items-center rounded-lg border border-zinc-200 px-3.5 text-sm hover:bg-zinc-100 dark:border-zinc-800 dark:hover:bg-zinc-800 sm:inline-flex">Ver partidos</a>
    </div>

    @if($summary)
        <div class="mb-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
            <x-stat-tile class="border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900" label="Partidos jugados" :value="$summary['played']" />
            <x-stat-tile class="border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900" label="Goles por partido" :value="Fmt::dec($summary['goals'], 2)" />
            <x-stat-tile class="border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900" label="Gana el local" :value="Fmt::pct($summary['home'])" :hint="'Empate ' . Fmt::pct($summary['draw']) . ' · Visita ' . Fmt::pct($summary['away'])" />
            <x-stat-tile class="border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900" label="Ambos marcan" :value="Fmt::pct($summary['btts'])" />
        </div>
    @endif

    <div class="grid gap-3 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            @if(count($phases) > 1)
                <x-tabs :tabs="$phases" :active="$phase" param="fase" />
            @endif

            <x-card :title="count($phases) > 1 ? 'Tabla · ' . $phases[$phase][0] : 'Tabla de posiciones'" :padded="false">
                <div class="pb-3">
                    <x-standings-table :rows="$table" :highlight="auth()->user()?->favoriteTeamIds() ?? []" />
                </div>
            </x-card>

            @if($scorers->isNotEmpty() || $assisters->isNotEmpty())
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-card title="Goleadores" :padded="false">
                        <div class="px-5 pb-3"><x-player-ranking :rows="$scorers" column="goals" unit="goles" /></div>
                    </x-card>
                    <x-card title="Asistencias" :padded="false">
                        <div class="px-5 pb-3"><x-player-ranking :rows="$assisters" column="assists" unit="asist." /></div>
                    </x-card>
                </div>
            @endif

            @if($homeAway)
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach(['home' => 'Mejores de local', 'away' => 'Mejores de visitante'] as $side => $title)
                        <x-card :title="$title" subtitle="Puntos por partido">
                            @foreach($homeAway[$side] as $r)
                                <div class="flex items-center gap-3 border-t border-zinc-100 py-2 text-sm first:border-0 first:pt-0 dark:border-zinc-800">
                                    <a href="{{ route('teams.show', $r['team']) }}" class="flex min-w-0 flex-1 items-center gap-2 hover:underline">
                                        <x-team-badge :team="$r['team']" size="sm" /><span class="truncate">{{ $r['team']->name }}</span>
                                    </a>
                                    <span class="text-xs text-zinc-500 tabular-nums dark:text-zinc-400">{{ $r['won'] }}G {{ $r['drawn'] }}E {{ $r['lost'] }}P</span>
                                    <span class="w-9 text-right font-semibold tabular-nums">{{ Fmt::dec($r['ppg'], 2) }}</span>
                                </div>
                            @endforeach
                        </x-card>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="space-y-3">
            @if($summary)
                <x-card title="Partidos por número de goles" subtitle="Toda la temporada">
                    @foreach($summary['over'] as $line => $rate)
                        <div class="flex items-center justify-between border-t border-zinc-100 py-2 text-sm first:border-0 first:pt-0 dark:border-zinc-800">
                            <span>Más de {{ $line }}</span>
                            <x-prob-value :p="$rate" />
                        </div>
                    @endforeach
                </x-card>
            @endif

            @if($upcoming->isNotEmpty())
                <x-card title="Próximos partidos">
                    @foreach($upcoming as $f)<x-fixture-row :fixture="$f" />@endforeach
                </x-card>
            @endif

            <x-card title="Últimos resultados">
                @forelse($recent as $f)
                    <x-fixture-row :fixture="$f" />
                @empty
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Aún no hay resultados.</p>
                @endforelse
            </x-card>
        </div>
    </div>
</x-layouts.app>
