@use('App\Support\Fmt')
<x-layouts.app :title="$player->name">
    <x-breadcrumbs :items="array_values(array_filter([
        $team ? [$team->name, route('teams.show', $team)] : null,
        [$player->name, null],
    ]))" />

    {{-- Ficha --}}
    <x-card class="mb-3">
        <div class="flex flex-wrap items-center gap-5">
            <img src="{{ $player->photo() }}" alt="{{ $player->name }}" class="size-24 rounded-2xl bg-zinc-100 object-cover object-top dark:bg-zinc-800" onerror="this.style.visibility='hidden'">
            <div class="min-w-0 flex-1">
                <h1 class="text-2xl font-semibold tracking-tight">{{ $player->name }}</h1>
                @if($player->firstname)
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $player->firstname }} {{ $player->lastname }}</p>
                @endif
                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-zinc-600 dark:text-zinc-300">
                    @if($team)
                        <a href="{{ route('teams.show', $team) }}" class="flex items-center gap-1.5 hover:underline"><x-team-badge :team="$team" size="sm" />{{ $team->name }}</a>
                    @endif
                    @if($player->positionLabel())<span>{{ $player->positionLabel() }}</span>@endif
                    @if($player->age)<span>{{ $player->age }} años</span>@endif
                    @if($player->nationality)<span>{{ $player->nationality }}</span>@endif
                    @if($player->height)<span>{{ $player->height }}</span>@endif
                </div>
            </div>
        </div>
    </x-card>

    @if($stats->isEmpty())
        <x-empty-state icon="user">Aún no hay estadísticas de este jugador en las ligas que seguimos.</x-empty-state>
    @else
        <div class="mb-3 grid grid-cols-3 gap-2 sm:grid-cols-6">
            @foreach([
                ['Partidos', $totals['appearances'], null],
                ['Goles', $totals['goals'], null],
                ['Asistencias', $totals['assists'], null],
                ['Calificación', $totals['rating'] ? Fmt::dec($totals['rating'], 2) : '—', 'promedio'],
                ['Minutos', number_format($totals['minutes'], 0, ',', '.'), null],
                ['G + A por 90\'', Fmt::dec($totals['per90'], 2), 'cada partido completo'],
            ] as [$label, $value, $hint])
                <x-stat-tile class="border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900" :label="$label" :value="$value" :hint="$hint" />
            @endforeach
        </div>

        <x-card title="Por competición" subtitle="Temporada {{ $stats->first()->league->seasonLabel() }}" :padded="false" class="mb-3">
            <div class="overflow-x-auto pb-2">
                <table class="w-full text-sm tabular-nums">
                    <thead class="text-xs text-zinc-500 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 pb-2 text-left font-normal">Competición</th>
                            <th class="px-2 pb-2 font-normal">PJ</th>
                            <th class="px-2 pb-2 font-normal">Min</th>
                            <th class="px-2 pb-2 font-normal">Goles</th>
                            <th class="px-2 pb-2 font-normal">Asist.</th>
                            <th class="hidden px-2 pb-2 font-normal sm:table-cell">Tiros (al arco)</th>
                            <th class="hidden px-2 pb-2 font-normal sm:table-cell">Pases clave</th>
                            <th class="px-2 pb-2 font-normal">Tarjetas</th>
                            <th class="px-5 pb-2 text-right font-normal">Calif.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stats as $s)
                            <tr class="border-t border-zinc-100 text-center dark:border-zinc-800">
                                <td class="px-5 py-2.5 text-left">
                                    <a href="{{ route('leagues.show', $s->league) }}" class="font-medium hover:underline">{{ $s->league->name }}</a>
                                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ $s->team->name }}</span>
                                </td>
                                <td class="px-2">{{ $s->appearances }}</td>
                                <td class="px-2">{{ number_format($s->minutes, 0, ',', '.') }}</td>
                                <td class="px-2 font-semibold">{{ $s->goals }}</td>
                                <td class="px-2">{{ $s->assists }}</td>
                                <td class="hidden px-2 sm:table-cell">{{ $s->shots }} ({{ $s->shots_on }})</td>
                                <td class="hidden px-2 sm:table-cell">{{ $s->key_passes }}</td>
                                <td class="px-2">
                                    <span class="inline-flex items-center gap-1"><x-match.event-icon type="yellow" class="h-3! w-2!" />{{ $s->yellow }}</span>
                                    @if($s->red)<span class="ml-1 inline-flex items-center gap-1"><x-match.event-icon type="red" class="h-3! w-2!" />{{ $s->red }}</span>@endif
                                </td>
                                <td class="px-5 text-right font-medium">{{ $s->rating ? Fmt::dec($s->rating, 2) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        @if($matches->isNotEmpty())
            <x-card title="Sus últimos partidos" subtitle="Con alineación descargada">
                @foreach($matches as $m)
                    @php $f = $m['fixture']; @endphp
                    <a href="{{ route('fixtures.show', ['fixture' => $f, 'tab' => 'alineaciones']) }}"
                       class="-mx-2 flex items-center gap-3 rounded-lg border-t border-zinc-100 px-2 py-2.5 text-sm first:border-0 hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800/50">
                        <span class="w-14 shrink-0 text-xs text-zinc-500 dark:text-zinc-400">{{ $f->localKickoff()->format('d/m/y') }}</span>
                        <span class="min-w-0 flex-1 truncate">{{ $f->homeTeam->name }} <b class="tabular-nums">{{ $f->home_goals }}–{{ $f->away_goals }}</b> {{ $f->awayTeam->name }}</span>
                        <span class="hidden text-xs text-zinc-500 sm:inline dark:text-zinc-400">{{ $m['starter'] ? 'Titular' : 'Suplente' }}</span>
                        @for($i = 0; $i < $m['goals']; $i++)<x-icon name="ball" class="size-4" />@endfor
                        @if($m['assists'])<span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $m['assists'] }} asist.</span>@endif
                        @if($m['card'])<x-match.event-icon :type="$m['card']" class="h-3.5! w-2.5!" />@endif
                        <span class="w-8 text-right font-semibold tabular-nums">{{ $m['rating'] ? Fmt::dec($m['rating']) : '—' }}</span>
                    </a>
                @endforeach
            </x-card>
        @endif
    @endif
</x-layouts.app>
