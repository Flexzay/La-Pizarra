{{--
    Goles partido a partido: a favor hacia arriba (verde) y en contra hacia abajo (naranja).
    games: [['for' => int, 'against' => int, 'label' => 'G', 'tip' => 'texto del tooltip'], ...] en orden cronológico.
--}}
@props(['games' => []])
@php
    $max = max(3, collect($games)->max(fn ($g) => max($g['for'], $g['against'])) ?? 0);
    $pct = fn (int $goals) => round($goals / $max * 100, 2);
@endphp
<div {{ $attributes }}>
    <x-chart.legend class="mb-3" :items="[
        ['Goles a favor', 'bg-emerald-600 dark:bg-emerald-500'],
        ['Goles en contra', 'bg-orange-600'],
    ]" />

    <div class="flex gap-2">
        {{-- Eje Y: goles --}}
        <div class="flex h-44 w-4 flex-col justify-between text-right text-[10px] text-zinc-400 tabular-nums">
            <span class="-mt-1.5">{{ $max }}</span>
            <span>0</span>
            <span class="-mb-1.5">{{ $max }}</span>
        </div>

        <div class="flex-1">
            <div class="relative h-44">
                {{-- Líneas guía: una por gol y la base en el centro --}}
                @for($i = 1; $i <= $max; $i++)
                    <div class="absolute inset-x-0 border-t border-dashed border-zinc-100 dark:border-zinc-800" style="top: {{ 50 - $i / $max * 50 }}%"></div>
                    <div class="absolute inset-x-0 border-t border-dashed border-zinc-100 dark:border-zinc-800" style="top: {{ 50 + $i / $max * 50 }}%"></div>
                @endfor
                <div class="absolute inset-x-0 top-1/2 border-t border-zinc-300 dark:border-zinc-600"></div>

                <div class="relative grid h-full" style="grid-template-columns: repeat({{ max(1, count($games)) }}, minmax(0, 1fr))">
                    @foreach($games as $g)
                        <div tabindex="0" data-tip="{{ $g['tip'] }}" class="group flex h-full cursor-default flex-col rounded-md outline-none hover:bg-zinc-100/70 focus-visible:ring-2 focus-visible:ring-emerald-500 dark:hover:bg-zinc-800/50">
                            <div class="flex h-1/2 items-end justify-center">
                                @if($g['for'] > 0)
                                    <div class="w-3/5 max-w-4 rounded-t bg-emerald-600 dark:bg-emerald-500" style="height: {{ $pct($g['for']) }}%"></div>
                                @endif
                            </div>
                            <div class="flex h-1/2 items-start justify-center">
                                @if($g['against'] > 0)
                                    <div class="w-3/5 max-w-4 rounded-b bg-orange-600" style="height: {{ $pct($g['against']) }}%"></div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Eje X: resultado de cada partido --}}
            <div class="mt-1.5 grid text-center text-[10px] font-medium" style="grid-template-columns: repeat({{ max(1, count($games)) }}, minmax(0, 1fr))">
                @foreach($games as $g)
                    <span @class([
                        'font-semibold text-zinc-800 dark:text-zinc-200' => $g['label'] === 'G',
                        'text-zinc-400' => $g['label'] !== 'G',
                    ])>{{ $g['label'] }}</span>
                @endforeach
            </div>
        </div>
    </div>
    <p class="mt-2 text-[11px] text-zinc-400">Del más antiguo (izquierda) al más reciente (derecha). G ganó · E empató · P perdió. Pasa el mouse por cada partido para ver el detalle.</p>
</div>
