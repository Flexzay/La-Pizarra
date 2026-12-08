@use('App\Support\Fmt')
@php
    $outOf10 = fn (?float $r) => $r === null ? '—' : (string) round($r * 10);
    $pickText = fn ($f) => match ($f->prediction->pick()) {
        'H' => 'Gana ' . $f->homeTeam->name,
        'A' => 'Gana ' . $f->awayTeam->name,
        default => 'Empate',
    };
    $pickProb = fn ($f) => max($f->prediction->home_win, $f->prediction->draw, $f->prediction->away_win);
    $compare = [
        ['La Pizarra (el modelo)', $winner, 'bg-emerald-500'],
        ['Apostar siempre al local', $alwaysHome, 'bg-zinc-400 dark:bg-zinc-500'],
        ['Elegir al azar', 1 / 3, 'bg-zinc-300 dark:bg-zinc-700'],
    ];
@endphp

<x-layouts.app title="Aciertos del modelo">
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">¿Qué tanto acierta?</h1>
            <p class="mt-1 max-w-2xl text-sm text-zinc-500 dark:text-zinc-400">
                Antes de cada partido el modelo hizo su pronóstico (sin saber el resultado). Aquí lo comparamos con lo que pasó de verdad
                en <b class="text-zinc-700 dark:text-zinc-300">{{ number_format($total) }} partidos</b>.
            </p>
        </div>
        <form method="GET" action="{{ route('accuracy') }}">
            <x-league-select :leagues="$leagues" :selected="$leagueId" />
        </form>
    </div>

    @if($total === 0)
        <x-empty-state icon="chart">Todavía no hay partidos terminados con pronóstico.</x-empty-state>
    @else
        {{-- Lo principal: el ganador --}}
        <div class="grid gap-3 lg:grid-cols-5">
            <x-card class="lg:col-span-3">
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">¿Quién gana? (local, empate o visitante)</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight">
                    Acierta <span class="text-emerald-600 dark:text-emerald-400">{{ $outOf10($winner) }} de cada 10</span> partidos
                </p>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ Fmt::pct($winner) }} de aciertos. Comparado con otras formas de elegir:</p>

                <div class="mt-5 space-y-3">
                    @foreach($compare as [$label, $value, $color])
                        <div>
                            <div class="mb-1 flex justify-between text-sm">
                                <span @class(['font-medium' => $loop->first])>{{ $label }}</span>
                                <span class="tabular-nums">{{ Fmt::pct($value) }}</span>
                            </div>
                            <div class="h-2.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div class="h-full rounded-full {{ $color }}" style="width: {{ round($value * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="mt-4 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                    En fútbol hay 3 resultados posibles, así que al azar acertarías 1 de cada 3. Acertar alrededor de la mitad es un buen resultado.
                </p>
            </x-card>

            <x-card class="lg:col-span-2" title="Cuando el modelo está muy seguro">
                @if($confident['count'] > 0)
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Partidos donde le dio <b>65% o más</b> a un resultado:</p>
                    <p class="mt-3 text-3xl font-semibold text-emerald-600 dark:text-emerald-400">{{ Fmt::pct($confident['rate']) }}</p>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">de aciertos en {{ $confident['count'] }} partidos</p>
                    <p class="mt-4 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                        Si este número es más alto que el general, significa que las probabilidades del modelo sí tienen sentido: cuanto más seguro está, más acierta.
                    </p>
                @else
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Aún no hay partidos con un favorito tan claro.</p>
                @endif
            </x-card>
        </div>

        {{-- Gráficas: evolución y honestidad de las probabilidades --}}
        <div class="mt-3 grid gap-3 lg:grid-cols-2">
            @if(count($byMonth) >= 2)
                <x-card title="Aciertos mes a mes" subtitle="¿Quién gana? · % de aciertos">
                    <x-chart.line :points="$byMonth" :min="0.2" :max="0.8" :ticks="[0.2, 0.4, 0.6, 0.8]"
                                  :ref="['value' => 1 / 3, 'label' => 'Al azar 33%']" />
                    <p class="mt-3 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                        Cada punto es un mes. Si la línea se mantiene por encima de la raya punteada, el modelo le gana al azar de forma constante, no por suerte de un mes.
                    </p>
                </x-card>
            @endif

            @if(count($calibration) >= 2)
                <x-card title="¿Sus porcentajes son honestos?" subtitle="Confianza en el favorito">
                    <x-chart.calibration :bins="$calibration" />
                    <p class="mt-3 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                        Si el modelo dice 60%, el favorito debería ganar unas 6 de cada 10 veces. Cuando la barra llega cerca de la raya, sus porcentajes son confiables.
                    </p>
                </x-card>
            @endif
        </div>

        {{-- Goles y ambos marcan --}}
        <h2 class="mt-8 mb-3 text-sm font-semibold">Mercados de goles</h2>
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach($markets as [$label, $value, $question])
                <x-card>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $question }}</p>
                    <p class="mt-1 text-sm font-medium">{{ $label }}</p>
                    <p class="mt-3 text-2xl font-semibold tabular-nums">{{ Fmt::pct($value) }}</p>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                        <div class="h-full rounded-full {{ $value >= 0.6 ? 'bg-emerald-500' : 'bg-zinc-400 dark:bg-zinc-500' }}" style="width: {{ round($value * 100) }}%"></div>
                    </div>
                    <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">Acierta {{ $outOf10($value) }} de cada 10</p>
                </x-card>
            @endforeach
        </div>
        <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">Aquí hay solo 2 opciones (sí o no), así que al azar acertarías 5 de cada 10.</p>

        {{-- Partido por partido --}}
        <x-card title="Partido por partido" subtitle="Lo que dijo el modelo antes y lo que pasó" :padded="false" class="mt-8">
            <div class="overflow-x-auto pb-2">
                <table class="w-full text-sm">
                    <thead class="text-xs text-zinc-500 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 pb-2 text-left font-normal">Partido</th>
                            <th class="px-2 pb-2 text-left font-normal">El modelo dijo</th>
                            <th class="px-2 pb-2 font-normal">Resultado real</th>
                            <th class="px-5 pb-2 text-right font-normal">¿Acertó?</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recent as $f)
                            @php $hit = $f->prediction->pick() === $f->result(); @endphp
                            <tr class="border-t border-zinc-100 dark:border-zinc-800">
                                <td class="px-5 py-2.5">
                                    <a href="{{ route('fixtures.show', $f) }}" class="hover:underline">{{ $f->homeTeam->name }} vs {{ $f->awayTeam->name }}</a>
                                    <span class="block text-xs text-zinc-400">{{ $f->localKickoff()->format('d/m/Y') }}</span>
                                </td>
                                <td class="px-2 py-2.5">
                                    {{ $pickText($f) }}
                                    <span class="text-xs text-zinc-400 tabular-nums">({{ Fmt::pct($pickProb($f)) }})</span>
                                </td>
                                <td class="px-2 py-2.5 text-center font-medium tabular-nums">{{ $f->home_goals }} – {{ $f->away_goals }}</td>
                                <td class="px-5 py-2.5 text-right">
                                    <span @class([
                                        'inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-medium',
                                        'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' => $hit,
                                        'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400' => ! $hit,
                                    ])>
                                        <x-icon :name="$hit ? 'check' : 'x'" class="size-3" />{{ $hit ? 'Sí' : 'No' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
</x-layouts.app>
