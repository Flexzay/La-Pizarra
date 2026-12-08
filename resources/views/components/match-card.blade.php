{{--
    Tarjeta de un partido en las listas.
    Para cambiar el diseño de TODAS las tarjetas, solo edita este archivo.
    Uso: <x-match-card :fixture="$fixture" />
--}}
@props(['fixture'])
@php
    $f = $fixture;
    $p = $f->prediction;
    $mk = $p?->markets();
    $mine = auth()->user()?->favoriteTeamIds() ?? [];
    $favorite = $p && max($p->home_win, $p->away_win) >= 0.5
        ? ($p->home_win > $p->away_win ? $f->homeTeam : $f->awayTeam)
        : null;
@endphp
<a href="{{ route('fixtures.show', $f) }}"
   {{ $attributes->class('group flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-4 transition hover:border-zinc-300 hover:shadow-sm dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-zinc-700') }}>
    <div class="flex items-center justify-between text-xs">
        <x-match-status :fixture="$f" />
        @if($favorite)
            <span class="text-zinc-400 dark:text-zinc-500">Favorito: <span class="font-medium text-zinc-600 dark:text-zinc-300">{{ $favorite->initials() }}</span></span>
        @endif
    </div>

    <div class="space-y-2">
        @foreach([[$f->homeTeam, $f->home_goals, 'home', 'H'], [$f->awayTeam, $f->away_goals, 'away', 'A']] as [$team, $goals, $side, $result])
            <div class="flex items-center gap-2.5">
                <x-team-badge :team="$team" size="sm" :tone="$side" />
                <span @class(['flex-1 truncate text-sm', 'font-semibold' => $f->result() === $result])>
                    {{ $team->name }}
                    @if(in_array($team->id, $mine, true))
                        <x-icon name="star" fill="currentColor" class="ml-0.5 inline size-3 align-baseline text-amber-500" />
                    @endif
                </span>
                @if($f->hasScore())
                    <span class="text-sm font-semibold tabular-nums">{{ $goals }}</span>
                @endif
            </div>
        @endforeach
    </div>

    @if($p)
        <x-prob-bar :prediction="$p" />
        <div class="flex flex-wrap gap-1.5">
            <x-market-chip label="Más de 1.5" :p="$mk['total']['1.5']['over']" />
            <x-market-chip label="Más de 2.5" :p="$mk['total']['2.5']['over']" />
            <x-market-chip label="Ambos marcan" :p="$mk['btts']['yes']" />
        </div>
    @else
        <p class="text-xs text-zinc-400 dark:text-zinc-500">Sin datos suficientes para pronosticar</p>
    @endif
</a>
