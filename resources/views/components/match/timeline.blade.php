{{--
    Incidencias minuto a minuto: local a la izquierda, visitante a la derecha.
    fixture: el partido (usa events, ht_home_goals, ht_away_goals).
--}}
@use('App\Support\Fmt')
@props(['fixture'])
@php
    $events = collect($fixture->events ?? []);
    $firstHalf = $events->filter(fn ($e) => $e['minute'] <= 45);
    $rest = $events->filter(fn ($e) => $e['minute'] > 45);
    $label = fn ($e) => match ($e['type']) {
        'goal' => 'Gol', 'penalty' => 'Gol de penal', 'own_goal' => 'Autogol', 'missed_penalty' => 'Penal fallado',
        'yellow' => 'Amarilla', 'red' => 'Roja', 'second_yellow' => 'Doble amarilla', 'sub' => 'Cambio',
        default => 'VAR: ' . $e['detail'],
    };
@endphp

@php
    $divider = function (string $text, ?string $score) {
        return '<li class="my-3 flex items-center gap-3 text-[11px] font-medium text-zinc-500 dark:text-zinc-400">'
            . '<span class="h-px flex-1 bg-zinc-200 dark:bg-zinc-800"></span>'
            . e($text) . ($score !== null ? ' <span class="tabular-nums text-zinc-900 dark:text-zinc-100">' . e($score) . '</span>' : '')
            . '<span class="h-px flex-1 bg-zinc-200 dark:bg-zinc-800"></span></li>';
    };
@endphp

<ol {{ $attributes->class('text-sm') }}>
    @foreach([[$firstHalf, null], [$rest, 'ht']] as [$group, $before])
        @if($before === 'ht' && ($firstHalf->isNotEmpty() || $rest->isNotEmpty()))
            {!! $divider('Descanso', $fixture->ht_home_goals !== null ? $fixture->ht_home_goals . ' – ' . $fixture->ht_away_goals : null) !!}
        @endif

        @foreach($group as $e)
            @php $home = $e['side'] === 'home'; @endphp
            <li class="grid grid-cols-[1fr_3.25rem_1fr] items-center gap-2 border-b border-zinc-100 py-2 last:border-0 dark:border-zinc-800/70">
                <div @class(['flex min-w-0 items-center gap-2', 'col-start-1 flex-row-reverse text-right' => $home, 'col-start-3 row-start-1' => ! $home])>
                    <x-match.event-icon :type="$e['type']" />
                    <div class="min-w-0">
                        @if($e['type'] === 'sub')
                            <p class="truncate font-medium">{{ $e['assist'] ?? '—' }}</p>
                            <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">Sale {{ $e['player'] }}</p>
                        @else
                            <p class="truncate font-medium">
                                {{ $e['player'] }}
                                @isset($e['score'])<span class="ml-1 tabular-nums text-zinc-500 dark:text-zinc-400">({{ str_replace('-', ' – ', $e['score']) }})</span>@endisset
                            </p>
                            <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $label($e) }}@if($e['assist'] && in_array($e['type'], ['goal', 'penalty'])) · asistencia de {{ $e['assist'] }}@endif
                            </p>
                        @endif
                    </div>
                </div>
                <span class="col-start-2 row-start-1 text-center text-xs font-semibold tabular-nums text-zinc-500 dark:text-zinc-400">{{ Fmt::minute($e) }}</span>
            </li>
        @endforeach
    @endforeach

    @if($fixture->isFinished())
        {!! $divider('Final', $fixture->home_goals . ' – ' . $fixture->away_goals) !!}
    @endif
</ol>
