{{-- Fila compacta de un partido (para listas de resultados en ligas y equipos) --}}
@props(['fixture'])
@php $f = $fixture; @endphp
<a href="{{ route('fixtures.show', $f) }}"
   {{ $attributes->class('grid grid-cols-[4.5rem_1fr_auto_1fr] items-center gap-2 border-t border-zinc-100 py-2 text-sm first:border-0 hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800/40') }}>
    <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $f->localKickoff()->format('d/m/y') }}</span>
    <span class="flex items-center justify-end gap-2 truncate text-right">
        <span class="truncate">{{ $f->homeTeam->name }}</span>
        <x-team-badge :team="$f->homeTeam" size="sm" />
    </span>
    <span class="w-14 text-center font-semibold tabular-nums">
        @if($f->hasScore()) {{ $f->home_goals }} – {{ $f->away_goals }} @else <span class="text-xs font-normal text-zinc-500">{{ $f->localKickoff()->format('H:i') }}</span> @endif
    </span>
    <span class="flex items-center gap-2 truncate">
        <x-team-badge :team="$f->awayTeam" size="sm" />
        <span class="truncate">{{ $f->awayTeam->name }}</span>
    </span>
</a>
