{{-- Ranking de jugadores (goleadores, asistidores). rows: PlayerStat con player y team; column: 'goals' | 'assists' --}}
@props(['rows', 'column', 'unit' => ''])
<ol>
    @foreach($rows as $i => $s)
        <li class="flex items-center gap-3 border-t border-zinc-100 py-2 text-sm first:border-0 dark:border-zinc-800">
            <span class="w-4 text-right text-xs text-zinc-400 tabular-nums">{{ $i + 1 }}</span>
            <img src="{{ $s->player->photo() }}" alt="" loading="lazy" class="size-8 shrink-0 rounded-full bg-zinc-100 object-cover object-top dark:bg-zinc-800" onerror="this.style.visibility='hidden'">
            <a href="{{ route('players.show', $s->player) }}" class="min-w-0 flex-1 hover:underline">
                <span class="block truncate font-medium">{{ $s->player->name }}</span>
                <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $s->team->name }} · {{ $s->appearances }} PJ</span>
            </a>
            <span class="text-right">
                <span class="block font-semibold tabular-nums">{{ $s->$column }}</span>
                <span class="block text-[10px] text-zinc-400">{{ $unit }}</span>
            </span>
        </li>
    @endforeach
</ol>
