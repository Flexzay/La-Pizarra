{{-- Entrenador y suplentes de un equipo, marcando quién entró y en qué minuto --}}
@use('App\Support\Fmt')
@props(['team', 'lineup', 'events' => [], 'tone' => 'home'])
@php
    $cameIn = collect($events)->where('type', 'sub')->keyBy('assist_id');
@endphp
<x-card {{ $attributes }}>
    <div class="mb-4 flex items-center gap-3">
        <x-team-badge :team="$team" size="sm" :tone="$tone" />
        <div class="min-w-0">
            <p class="truncate text-sm font-semibold">{{ $team->name }}</p>
            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                {{ $lineup['formation'] ?? '' }}@if($lineup['coach']) · DT: {{ $lineup['coach'] }}@endif
            </p>
        </div>
    </div>

    <p class="mb-2 text-xs font-medium tracking-wide text-zinc-500 uppercase dark:text-zinc-400">Suplentes</p>
    <ul class="text-sm">
        @foreach($lineup['subs'] as $p)
            @php $in = $cameIn[$p['id']] ?? null; @endphp
            <li class="flex items-center gap-3 border-t border-zinc-100 py-1.5 first:border-0 dark:border-zinc-800">
                <span class="w-5 text-right text-xs text-zinc-400 tabular-nums">{{ $p['number'] }}</span>
                <span @class(['size-7 shrink-0 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800', 'opacity-50' => ! $in])>
                    <img src="{{ \App\Services\ApiFootball::playerPhoto($p['id']) }}" alt="" loading="lazy" class="size-full object-cover object-top" onerror="this.remove()">
                </span>
                <span @class(['min-w-0 flex-1 truncate', 'text-zinc-400 dark:text-zinc-500' => ! $in])><a href="{{ route('players.show', $p['id']) }}" class="hover:underline">{{ $p['name'] }}</a></span>
                @if($in)
                    <span class="flex items-center gap-0.5 text-xs text-emerald-700 tabular-nums dark:text-emerald-400">
                        <x-icon name="arrow-up" class="size-3" />{{ Fmt::minute($in) }}
                    </span>
                @endif
                @if($p['rating'])
                    <span class="w-7 text-right text-xs font-medium tabular-nums">{{ number_format($p['rating'], 1) }}</span>
                @endif
            </li>
        @endforeach
    </ul>
</x-card>
