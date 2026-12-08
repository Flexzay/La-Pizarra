@use('App\Support\Fmt')
@php
    $p = $f->prediction;
    $mk = $p?->markets();
    $home = $f->homeTeam;
    $away = $f->awayTeam;
    $hasStats = $f->stats->count() === 2;
@endphp

<x-layouts.app :title="$home->name . ' vs ' . $away->name">
    <x-breadcrumbs :items="[
        ['Partidos', route('fixtures.index', ['fecha' => $f->localKickoff()->toDateString()])],
        [$f->league->name, route('leagues.show', $f->league)],
        [$home->name . ' vs ' . $away->name, null],
    ]" />

    {{-- Encabezado del partido --}}
    <x-card class="mb-4">
        <p class="mb-5 text-center text-xs text-zinc-500 dark:text-zinc-400">
            {{ $f->league->name }} · {{ $f->round }} · <span class="first-letter:uppercase">{{ $f->localKickoff()->translatedFormat('l j M Y, H:i') }}</span>
        </p>
        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-4 text-center">
            <div class="flex flex-col items-center gap-2">
                <a href="{{ route('teams.show', $home) }}" class="group flex flex-col items-center gap-2">
                    <x-team-badge :team="$home" size="lg" tone="home" />
                    <span class="text-sm font-medium group-hover:underline">{{ $home->name }}</span>
                </a>
                <span class="flex items-center gap-1.5 text-[11px] text-zinc-400">Local <x-favorite-button :team="$home" class="scale-90" /></span>
            </div>
            <div>
                @if($f->hasScore())
                    <p class="text-4xl font-semibold tabular-nums tracking-tight">{{ $f->home_goals }} – {{ $f->away_goals }}</p>
                @else
                    <p class="text-2xl font-semibold text-zinc-300 dark:text-zinc-600">vs</p>
                @endif
                <x-match-status :fixture="$f" class="mt-1 block text-xs" />
            </div>
            <div class="flex flex-col items-center gap-2">
                <a href="{{ route('teams.show', $away) }}" class="group flex flex-col items-center gap-2">
                    <x-team-badge :team="$away" size="lg" tone="away" />
                    <span class="text-sm font-medium group-hover:underline">{{ $away->name }}</span>
                </a>
                <span class="flex items-center gap-1.5 text-[11px] text-zinc-400">Visitante <x-favorite-button :team="$away" class="scale-90" /></span>
            </div>
        </div>
        <x-match.scorers :events="$f->events ?? []" class="mt-4" />
        @if($p)
            <x-prob-bar :prediction="$p" big :labels="['Gana ' . $home->initials(), 'Empate', 'Gana ' . $away->initials()]" class="mx-auto mt-6 max-w-md" />
        @endif
    </x-card>

    {{-- Pestañas: cada una con su propia dirección --}}
    <x-tabs :tabs="$tabs" :active="$tab" class="sticky top-[4.5rem] z-20 mb-4 shadow-sm" />

    @if($tab === 'resumen')
        @if($insights)
            <div class="mb-4 rounded-xl bg-zinc-900 p-5 text-white dark:bg-zinc-100 dark:text-zinc-900">
                <p class="text-xs uppercase tracking-wide opacity-60">Lo que dice el modelo</p>
                <p class="mt-1 text-xl font-semibold">{{ $insights['headline'] }}</p>
                <p class="mt-1 text-sm opacity-80">{{ $insights['sentence'] }}</p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($insights['picks'] as $pick)
                    <x-pick-card :pick="$pick" />
                @endforeach
                <div class="flex flex-col justify-center rounded-xl border border-dashed border-zinc-300 p-4 text-xs leading-relaxed text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                    <p class="font-medium text-zinc-700 dark:text-zinc-300">¿Cómo leer esto?</p>
                    <p class="mt-1">El porcentaje es la probabilidad según el modelo. La <b>cuota justa</b> es lo mínimo que debería pagar una casa para que valga la pena.</p>
                    <a href="{{ route('about') }}" class="mt-2 font-medium text-emerald-600 hover:underline dark:text-emerald-400">Ver cómo funciona →</a>
                </div>
            </div>

            @if($odds->isNotEmpty())
                <x-card title="Cuotas de las casas" subtitle="La mejor cuota de cada apuesta vs la cuota justa" class="mt-4">
                    <x-odds-table :rows="$odds" />
                    <p class="mt-3 text-[11px] text-zinc-400">En verde, las apuestas con valor: la casa paga al menos un {{ round(\App\Services\ValueBets::MIN_EDGE * 100) }}% más de lo justo.</p>
                </x-card>
            @endif

            <x-card title="¿La cuota de tu casa tiene valor?" class="mt-4"
                    :subtitle="$f->isFinished() ? 'Este partido ya se jugó: sirve de ejemplo' : null">
                <x-value-calculator :markets="$valueMarkets" :min-edge="\App\Services\ValueBets::MIN_EDGE" />
                <a href="{{ route('value.index') }}" class="mt-3 inline-block text-xs font-medium text-emerald-600 hover:underline dark:text-emerald-400">¿Qué es una apuesta con valor? →</a>
            </x-card>

            <x-card title="Resultado final y doble oportunidad" class="mt-4">
                <div class="grid grid-cols-3 gap-2">
                    @foreach(['1' => 'Gana ' . $home->initials(), 'X' => 'Empate', '2' => 'Gana ' . $away->initials()] as $key => $label)
                        <x-stat-tile :label="$label" :value="Fmt::pct($mk['1x2'][$key])" :hint="'Cuota ' . Fmt::odds($mk['1x2'][$key])" :highlight="$mk['1x2'][$key] === max($mk['1x2'])" />
                    @endforeach
                    @foreach(['1X' => $home->initials() . ' o empate', 'X2' => $away->initials() . ' o empate', '12' => 'No hay empate'] as $key => $label)
                        <x-stat-tile :label="$label" :value="Fmt::pct($mk['double'][$key])" :hint="'Cuota ' . Fmt::odds($mk['double'][$key])" :highlight="$mk['double'][$key] >= 0.75" />
                    @endforeach
                </div>
            </x-card>
        @else
            <x-empty-state icon="target">Todavía no hay suficientes partidos jugados en esta liga para pronosticar este encuentro.</x-empty-state>
        @endif

    @elseif($tab === 'partido')
        <x-card title="Incidencias" subtitle="Goles, tarjetas y cambios minuto a minuto">
            <div class="mb-3 grid grid-cols-[1fr_3.25rem_1fr] gap-2 text-xs font-medium text-zinc-500 dark:text-zinc-400">
                <span class="text-right">{{ $home->name }}</span>
                <span></span>
                <span>{{ $away->name }}</span>
            </div>
            <x-match.timeline :fixture="$f" />
        </x-card>

    @elseif($tab === 'alineaciones')
        <div class="grid gap-3 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)]">
            <div>
                <x-match.pitch :fixture="$f" />
                <p class="mt-2 text-[11px] leading-relaxed text-zinc-500 dark:text-zinc-400">
                    El número en el recuadro es la calificación del jugador (de 1 a 10): verde 7.5 o más, gris normal, naranja bajo 6.5.
                    <x-icon name="arrow-down" class="inline size-3" /> = minuto en que salió.
                </p>
            </div>
            <div class="space-y-3">
                <x-match.bench :team="$home" :lineup="$f->lineups['home']" :events="$f->events ?? []" tone="home" />
                <x-match.bench :team="$away" :lineup="$f->lineups['away']" :events="$f->events ?? []" tone="away" />
            </div>
        </div>

    @elseif($tab === 'goles')
        @if($p)
            <p class="mb-4 rounded-xl bg-zinc-100 px-4 py-3 text-sm text-zinc-600 dark:bg-zinc-900 dark:text-zinc-400">
                Las líneas terminan en <b>.5</b> para que no haya empate en la apuesta: <b>Más de 1.5</b> = 2 goles o más · <b>Menos de 1.5</b> = 0 o 1 gol.
                En verde, lo que tiene 65% o más.
            </p>
            <div class="grid gap-3 lg:grid-cols-2">
                <x-card title="Goles totales del partido" :subtitle="'Se esperan ' . Fmt::dec($p->home_xg + $p->away_xg) . ' goles'">
                    <x-ou-table :rows="$mk['total']" />
                </x-card>
                <x-card title="Marcadores más probables">
                    <div class="space-y-2">
                        @foreach($mk['scores'] as $s)
                            <div class="flex items-center gap-3 text-sm tabular-nums">
                                <span class="w-12 font-medium">{{ $s['home'] }} – {{ $s['away'] }}</span>
                                <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                    <span class="block h-full rounded-full bg-zinc-400 dark:bg-zinc-500" style="width: {{ min(100, $s['p'] / $mk['scores'][0]['p'] * 100) }}%"></span>
                                </span>
                                <span class="w-10 text-right text-zinc-500 dark:text-zinc-400">{{ Fmt::pct($s['p']) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-5 grid grid-cols-2 gap-2">
                        <x-stat-tile label="Ambos marcan: sí" :value="Fmt::pct($mk['btts']['yes'])" :hint="'Cuota ' . Fmt::odds($mk['btts']['yes'])" :highlight="$mk['btts']['yes'] >= 0.65" />
                        <x-stat-tile label="Ambos marcan: no" :value="Fmt::pct($mk['btts']['no'])" :hint="'Cuota ' . Fmt::odds($mk['btts']['no'])" :highlight="$mk['btts']['no'] >= 0.65" />
                    </div>
                </x-card>
                @foreach([[$home, $mk['home'], 'home', $p->home_xg], [$away, $mk['away'], 'away', $p->away_xg]] as [$team, $rows, $tone, $xg])
                    <x-card :title="'Goles de ' . $team->name" :subtitle="'Se esperan ' . Fmt::dec($xg)">
                        <x-ou-table :rows="$rows" />
                    </x-card>
                @endforeach
            </div>
        @else
            <x-empty-state icon="ball">Sin pronóstico de goles para este partido.</x-empty-state>
        @endif

    @elseif($tab === 'corners' && $setPieces)
        @php
            $c = $setPieces['corners'];
            $y = $setPieces['cards'];
            $hs = $f->stats->firstWhere('team_id', $f->home_team_id);
            $as = $f->stats->firstWhere('team_id', $f->away_team_id);
        @endphp
        <p class="mb-4 rounded-xl bg-zinc-100 px-4 py-3 text-sm text-zinc-600 dark:bg-zinc-900 dark:text-zinc-400">
            Calculado con los últimos {{ $setPieces['sample'] }}+ partidos de cada equipo que tienen estadísticas: cuántos corners y tarjetas
            saca cada uno y cuántos le saca al rival. En verde, lo que tiene 65% o más.
            @if($f->isFinished() && $hs && $as)
                <br><b class="text-zinc-900 dark:text-zinc-100">Lo que pasó:</b>
                {{ (int) $hs->corners + (int) $as->corners }} corners ({{ (int) $hs->corners }}–{{ (int) $as->corners }}) y
                {{ (int) $hs->yellow_cards + (int) $hs->red_cards + (int) $as->yellow_cards + (int) $as->red_cards }} tarjetas.
            @endif
        </p>

        <div class="grid gap-3 lg:grid-cols-2">
            <x-card title="Corners del partido" :subtitle="'Se esperan ' . Fmt::dec($c['home'] + $c['away']) . ' corners'">
                <x-ou-table :rows="$c['total']" unit="corners" />
            </x-card>

            <x-card title="Tarjetas del partido" :subtitle="'Se esperan ' . Fmt::dec($y['home'] + $y['away']) . ' tarjetas'">
                <x-ou-table :rows="$y['total']" unit="tarjetas" />
            </x-card>

            @foreach([['¿Quién saca más corners?', $c], ['¿Quién recibe más tarjetas?', $y]] as [$title, $m])
                <x-card :title="$title">
                    <div class="grid grid-cols-3 gap-2">
                        <x-stat-tile :label="$home->name" :value="Fmt::pct($m['more']['home'])" :hint="'Espera ' . Fmt::dec($m['home'])" :highlight="$m['more']['home'] >= 0.65" />
                        <x-stat-tile label="Igual" :value="Fmt::pct($m['more']['equal'])" />
                        <x-stat-tile :label="$away->name" :value="Fmt::pct($m['more']['away'])" :hint="'Espera ' . Fmt::dec($m['away'])" :highlight="$m['more']['away'] >= 0.65" />
                    </div>
                </x-card>
            @endforeach

            @foreach([[$home, $c['home_lines'], $c['home']], [$away, $c['away_lines'], $c['away']]] as [$team, $rows, $exp])
                <x-card :title="'Corners de ' . $team->name" :subtitle="'Se esperan ' . Fmt::dec($exp)">
                    <x-ou-table :rows="$rows" unit="corners" />
                </x-card>
            @endforeach
        </div>

    @elseif($tab === 'equipos')
        <div class="grid gap-3 lg:grid-cols-2">
            <x-card title="Forma reciente" subtitle="Últimos 5 partidos, del más viejo al más nuevo">
                @foreach([[$home, $homeForm, 'home'], [$away, $awayForm, 'away']] as [$team, $form, $tone])
                    <div class="flex items-center justify-between gap-3 border-t border-zinc-100 py-3 first:border-0 first:pt-0 dark:border-zinc-800">
                        <a href="{{ route('teams.show', $team) }}" class="flex items-center gap-2 text-sm hover:underline">
                            <x-team-badge :team="$team" size="sm" :tone="$tone" /> {{ $team->name }}
                        </a>
                        <x-form-badges :form="$form->reverse()" />
                    </div>
                @endforeach
                <p class="mt-3 text-[11px] text-zinc-400">G = ganó · E = empató · P = perdió</p>
            </x-card>

            @if($homeSplit || $awaySplit)
                <x-card title="Local vs. visitante" subtitle="Últimos 10 en casa y 10 de visita" class="lg:col-span-2">
                    <x-home-away :left="$homeSplit" :right="$awaySplit"
                                 :left-label="$home->name . ' en casa'" :right-label="$away->name . ' de visita'" />
                    <p class="mt-3 text-[11px] text-zinc-400">Cada equipo en la condición en la que juega este partido. En negrita, quién está mejor.</p>
                </x-card>
            @endif

            @if($homeAvg && $awayAvg)
                <x-card title="Promedios por partido" :subtitle="'Últimos ' . max($homeAvg['games'], $awayAvg['games']) . ' partidos'">
                    <table class="w-full text-sm tabular-nums">
                        <thead>
                            <tr class="text-xs text-zinc-500 dark:text-zinc-400">
                                <th class="pb-2 text-left font-normal">{{ $home->initials() }}</th>
                                <th></th>
                                <th class="pb-2 text-right font-normal">{{ $away->initials() }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach([
                                ['Goles a favor', 'goals_for', 'dec'],
                                ['Goles en contra', 'goals_against', 'dec'],
                                ['Partidos con más de 2.5', 'over_2_5', 'pct'],
                                ['Partidos con ambos marcan', 'btts', 'pct'],
                                ['Tiros', 'shots', 'dec'],
                                ['Corners', 'corners', 'dec'],
                                ['Tarjetas', 'cards', 'dec'],
                            ] as [$label, $key, $fmt])
                                <tr class="border-t border-zinc-100 dark:border-zinc-800">
                                    <td class="py-2">{{ Fmt::$fmt($homeAvg[$key]) }}</td>
                                    <td class="py-2 text-center text-xs text-zinc-500 dark:text-zinc-400">{{ $label }}</td>
                                    <td class="py-2 text-right">{{ Fmt::$fmt($awayAvg[$key]) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-card>
            @endif

            @if($hasStats)
                @php
                    $hs = $f->stats->firstWhere('team_id', $f->home_team_id);
                    $as = $f->stats->firstWhere('team_id', $f->away_team_id);
                @endphp
                <x-card title="Estadísticas de este partido" class="lg:col-span-2">
                    @foreach([['Posesión', 'possession', '%'], ['Tiros', 'shots', ''], ['Tiros al arco', 'shots_on_target', ''], ['Corners', 'corners', ''], ['Amarillas', 'yellow_cards', ''], ['Rojas', 'red_cards', '']] as [$label, $key, $suffix])
                        @php $hv = (int) $hs->$key; $av = (int) $as->$key; $tot = max(1, $hv + $av); @endphp
                        <div class="mb-3 last:mb-0">
                            <div class="flex justify-between text-sm tabular-nums">
                                <span>{{ $hv }}{{ $suffix }}</span>
                                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $label }}</span>
                                <span>{{ $av }}{{ $suffix }}</span>
                            </div>
                            <div class="mt-1 flex h-1.5 gap-0.5">
                                <div class="rounded-l-full bg-emerald-500" style="width: {{ $hv / $tot * 100 }}%"></div>
                                <div class="rounded-r-full bg-orange-500" style="width: {{ $av / $tot * 100 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </x-card>
            @endif
        </div>

    @else
        <x-card title="Enfrentamientos directos" subtitle="Últimos partidos entre los dos">
            @forelse($h2h as $g)
                <x-fixture-row :fixture="$g" />
            @empty
                <p class="text-sm text-zinc-500 dark:text-zinc-400">No se han enfrentado antes en los datos disponibles.</p>
            @endforelse
        </x-card>
    @endif
</x-layouts.app>
