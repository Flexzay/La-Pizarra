{{-- Barra 1X2: verde = local, gris = empate, naranja = visitante --}}
@props(['prediction', 'big' => false, 'labels' => ['1', 'X', '2']])
@php
    $h = (int) round($prediction->home_win * 100);
    $d = (int) round($prediction->draw * 100);
    $a = max(0, 100 - $h - $d);
@endphp
<div {{ $attributes }}>
    <div class="flex gap-0.5 overflow-hidden rounded-full {{ $big ? 'h-2.5' : 'h-1.5' }}">
        <div class="bg-emerald-500" style="width: {{ $h }}%"></div>
        <div class="bg-zinc-300 dark:bg-zinc-600" style="width: {{ $d }}%"></div>
        <div class="bg-orange-500" style="width: {{ $a }}%"></div>
    </div>
    <div class="mt-1.5 flex justify-between tabular-nums text-zinc-500 dark:text-zinc-400 {{ $big ? 'text-xs' : 'text-[11px]' }}">
        @foreach([$h, $d, $a] as $i => $value)
            <span>{{ $labels[$i] }} <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ $value }}%</span></span>
        @endforeach
    </div>
</div>
