{{-- Últimos resultados: G (ganó), E (empató), P (perdió). Acepta una lista de letras o la salida de TeamStats::form() --}}
@props(['form'])
@php
    $colors = [
        'G' => 'bg-emerald-500 text-white',
        'E' => 'bg-zinc-300 text-zinc-700 dark:bg-zinc-600 dark:text-zinc-100',
        'P' => 'bg-red-500 text-white',
    ];
    $items = collect($form)->map(fn ($g) => is_array($g) ? $g : ['letter' => $g, 'fixture' => null]);
@endphp
<span {{ $attributes->class('inline-flex gap-1') }}>
    @forelse($items as $g)
        <span class="inline-flex size-5 items-center justify-center rounded text-[10px] font-semibold {{ $colors[$g['letter']] }}"
              @if($g['fixture']) title="{{ $g['fixture']->homeTeam->name }} {{ $g['fixture']->home_goals }}-{{ $g['fixture']->away_goals }} {{ $g['fixture']->awayTeam->name }}" @endif>{{ $g['letter'] }}</span>
    @empty
        <span class="text-xs text-zinc-400">—</span>
    @endforelse
</span>
