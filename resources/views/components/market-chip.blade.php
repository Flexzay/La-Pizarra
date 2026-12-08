{{-- Etiqueta pequeña de un mercado. Se resalta en verde si la probabilidad es alta (>= 65%) --}}
@props(['label', 'p'])
@php $hot = $p >= 0.65; @endphp
<span {{ $attributes->class([
    'inline-flex items-center gap-1 rounded-md px-2 py-1 text-[11px] tabular-nums',
    'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' => $hot,
    'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => ! $hot,
]) }}>
    <span class="opacity-80">{{ $label }}</span>
    <span class="font-semibold">{{ round($p * 100) }}%</span>
</span>
