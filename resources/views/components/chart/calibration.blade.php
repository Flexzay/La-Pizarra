{{--
    "¿Las probabilidades son honestas?": por cada rango de confianza, compara
    lo que dijo el modelo (raya) con lo que pasó de verdad (barra).
    bins: [['label' => '45–55%', 'said' => 0.50, 'real' => 0.48, 'count' => 120], ...]
--}}
@props(['bins' => []])
<div {{ $attributes }}>
    <x-chart.legend class="mb-4" :items="[
        ['Lo que pasó (aciertos reales)', 'bg-emerald-600 dark:bg-emerald-500'],
        ['Lo que dijo el modelo', 'line bg-zinc-900 dark:bg-zinc-100'],
    ]" />

    <div class="space-y-3">
        @foreach($bins as $b)
            <div tabindex="0" data-tip="Cuando el modelo le dio {{ $b['label'] }} al favorito (promedio {{ round($b['said'] * 100) }}%), el favorito ganó {{ round($b['real'] * 100) }}% de las veces.&#10;{{ $b['count'] }} partidos."
                 class="grid cursor-default grid-cols-[6rem_1fr_2.5rem] items-center gap-3 rounded-md outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                <span class="text-xs text-zinc-500 tabular-nums dark:text-zinc-400">Le dio {{ $b['label'] }}</span>
                <div class="relative h-3 rounded-full bg-zinc-100 dark:bg-zinc-800">
                    <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-500" style="width: {{ round($b['real'] * 100, 1) }}%"></div>
                    <div class="absolute -inset-y-1 w-0.5 -translate-x-1/2 rounded-full bg-zinc-900 ring-2 ring-white dark:bg-zinc-100 dark:ring-zinc-900" style="left: {{ round($b['said'] * 100, 1) }}%"></div>
                </div>
                <span class="text-right text-sm font-medium tabular-nums">{{ round($b['real'] * 100) }}%</span>
            </div>
        @endforeach
    </div>
    <div class="mt-1 grid grid-cols-[6rem_1fr_2.5rem] gap-3 text-[10px] text-zinc-400 tabular-nums">
        <span></span>
        <div class="flex justify-between"><span>0%</span><span>50%</span><span>100%</span></div>
    </div>
</div>
