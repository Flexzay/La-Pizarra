{{-- Goleadores bajo el marcador, como en Flashscore: los del local a la izquierda, los del visitante a la derecha --}}
@use('App\Support\Fmt')
@props(['events' => []])
@php
    $goals = collect($events)->filter(fn ($e) => isset($e['for']));
    $line = fn ($e) => Fmt::shortName($e['player']) . ' ' . Fmt::minute($e)
        . match ($e['type']) { 'penalty' => ' (pen.)', 'own_goal' => ' (a.g.)', default => '' };
@endphp
@if($goals->isNotEmpty())
    <div {{ $attributes->class('grid grid-cols-[1fr_auto_1fr] gap-4 text-xs text-zinc-500 dark:text-zinc-400') }}>
        <ul class="space-y-0.5 text-right">
            @foreach($goals->where('for', 'home') as $e)<li><a href="{{ route('players.show', $e['player_id']) }}" class="hover:underline">{{ $line($e) }}</a></li>@endforeach
        </ul>
        <x-icon name="ball" class="mt-0.5 size-3.5 text-zinc-400" />
        <ul class="space-y-0.5">
            @foreach($goals->where('for', 'away') as $e)<li><a href="{{ route('players.show', $e['player_id']) }}" class="hover:underline">{{ $line($e) }}</a></li>@endforeach
        </ul>
    </div>
@endif
