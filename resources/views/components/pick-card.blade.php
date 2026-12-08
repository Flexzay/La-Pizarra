{{-- Un pronóstico explicado en palabras simples. $pick viene de MatchInsights --}}
@props(['pick'])
@use('App\Support\Fmt')
<div {{ $attributes->class('flex flex-col rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900') }}>
    <div class="flex items-center justify-between gap-2">
        <p class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ $pick['title'] }}</p>
        @if($pick['hit'] !== null)
            <span @class([
                'inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[11px] font-medium',
                'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' => $pick['hit'],
                'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400' => ! $pick['hit'],
            ])>
                <x-icon :name="$pick['hit'] ? 'check' : 'x'" class="size-3" />{{ $pick['hit'] ? 'Acertó' : 'Falló' }}
            </span>
        @endif
    </div>
    <p class="mt-2 text-base font-semibold">{{ $pick['pick'] }}</p>
    <div class="mt-2 flex items-center gap-3">
        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
            <div class="h-full rounded-full {{ $pick['p'] >= 0.65 ? 'bg-emerald-500' : 'bg-zinc-400 dark:bg-zinc-500' }}" style="width: {{ round($pick['p'] * 100) }}%"></div>
        </div>
        <span class="text-sm font-semibold tabular-nums">{{ Fmt::pct($pick['p']) }}</span>
    </div>
    <p class="mt-2 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">{{ $pick['note'] }}</p>
    <p class="mt-auto pt-2 text-[11px] text-zinc-400 dark:text-zinc-500">Cuota justa {{ Fmt::odds($pick['p']) }}</p>
</div>
