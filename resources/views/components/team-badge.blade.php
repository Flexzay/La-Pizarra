{{-- Escudo del equipo (o sus iniciales si no hay logo). size: sm | md | lg --}}
@props(['team', 'size' => 'md', 'tone' => 'neutral'])
@php
    $box = ['sm' => 'size-5', 'md' => 'size-8', 'lg' => 'size-14'][$size];
    $text = ['sm' => 'text-[8px]', 'md' => 'text-[10px]', 'lg' => 'text-sm'][$size];
    $tones = [
        'neutral' => 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300',
        'home' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
        'away' => 'bg-orange-50 text-orange-700 dark:bg-orange-500/10 dark:text-orange-400',
    ];
@endphp
@if($team->logo)
    <img src="{{ $team->logo }}" alt="" loading="lazy" {{ $attributes->class([$box, 'shrink-0 object-contain']) }}>
@else
    <span {{ $attributes->class([$box, $text, $tones[$tone], 'inline-flex shrink-0 items-center justify-center rounded-full font-semibold']) }}>
        {{ $team->initials() }}
    </span>
@endif
