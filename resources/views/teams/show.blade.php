@use('App\Support\Fmt')
<x-layouts.app :title="$team->name">
    <x-breadcrumbs :items="array_values(array_filter([
        ['Ligas', route('leagues.index')],
        $league ? [$league->name, route('leagues.show', $league)] : null,
        [$team->name, null],
    ]))" />

    <div class="mb-6 flex flex-wrap items-center gap-4">
        <x-team-badge :team="$team" size="lg" />
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-semibold tracking-tight">{{ $team->name }}</h1>
                <x-favorite-button :team="$team" label />
            </div>
            @if($row)
                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ $row['position'] }}.º en {{ $league->name }} · {{ $row['pts'] }} pts · {{ $row['won'] }}G {{ $row['drawn'] }}E {{ $row['lost'] }}P
                </p>
            @endif
        </div>
        <div class="w-full sm:ml-auto sm:w-auto">
            <p class="mb-1 text-xs text-zinc-500 dark:text-zinc-400">Últimos 10</p>
            <x-form-badges :form="$form->reverse()" />
        </div>
    </div>

    @if($avg)
        <div class="mb-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
            @foreach([
                ['Goles a favor', Fmt::dec($avg['goals_for']), 'por partido'],
                ['Goles en contra', Fmt::dec($avg['goals_against']), 'por partido'],
                ['Más de 2.5', Fmt::pct($avg['over_2_5']), 'de sus partidos'],
                ['Ambos marcan', Fmt::pct($avg['btts']), 'de sus partidos'],
            ] as [$label, $value, $hint])
                <x-stat-tile class="border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900" :label="$label" :value="$value" :hint="$hint" />
            @endforeach
        </div>
    @endif

    @if($split['home'] || $split['away'])
        <x-card title="Local vs. visitante" subtitle="Toda la temporada, en todas las competiciones" class="mb-3">
            <x-home-away :left="$split['home']" :right="$split['away']" left-label="En casa" right-label="De visita" />
            <p class="mt-3 text-[11px] text-zinc-400">En negrita, dónde le va mejor.</p>
        </x-card>
    @endif

    @if(count($goalsChart) >= 3)
        <x-card title="Goles partido a partido" :subtitle="'Últimos ' . count($goalsChart) . ' partidos'" class="mb-3">
            <x-chart.goals-bars :games="$goalsChart" />
        </x-card>
    @endif

    <div class="grid gap-3 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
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

        <x-card title="Goles en sus partidos" :subtitle="'Últimos ' . $sample">
            @foreach($overRates as $line => $rate)
                <div class="flex items-center justify-between border-t border-zinc-100 py-2 text-sm first:border-0 first:pt-0 dark:border-zinc-800">
                    <span>Más de {{ $line }}</span>
                    <x-prob-value :p="$rate" />
                </div>
            @endforeach
            @if($avg && $avg['corners'] !== null)
                <p class="mt-4 text-xs text-zinc-500 dark:text-zinc-400">
                    Promedio: {{ Fmt::dec($avg['corners']) }} corners y {{ Fmt::dec($avg['cards']) }} tarjetas por partido.
                </p>
            @endif
        </x-card>
    </div>
</x-layouts.app>
