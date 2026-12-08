{{-- Porcentaje con mini barra. Verde si es >= 65% --}}
@props(['p'])
@php $hot = $p >= 0.65; @endphp
<span class="inline-flex items-center justify-end gap-2">
    <span class="hidden h-1.5 w-12 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800 sm:inline-block">
        <span class="block h-full rounded-full {{ $hot ? 'bg-emerald-500' : 'bg-zinc-400 dark:bg-zinc-500' }}" style="width: {{ round($p * 100) }}%"></span>
    </span>
    <span @class(['w-9 text-right', 'font-semibold text-emerald-600 dark:text-emerald-400' => $hot])>{{ round($p * 100) }}%</span>
</span>
