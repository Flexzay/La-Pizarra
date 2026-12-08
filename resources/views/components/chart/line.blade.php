{{--
    Gráfica de línea de una sola serie, con línea de referencia opcional.
    points: [['label' => 'ago', 'value' => 0.52, 'tip' => 'texto'], ...]
    min / max: rango del eje Y. ticks: valores con línea guía. ref: ['value' => 0.33, 'label' => 'Al azar'].
    format: función para mostrar los valores (por defecto porcentaje).
--}}
@props(['points' => [], 'min' => 0, 'max' => 1, 'ticks' => [], 'ref' => null, 'format' => null])
@php
    $format ??= fn ($v) => round($v * 100) . '%';
    $n = count($points);
    $x = fn (int $i) => round(($i + 0.5) / max(1, $n) * 100, 3);
    $y = fn (float $v) => round((1 - (min(max($v, $min), $max) - $min) / ($max - $min)) * 100, 3);
    $path = collect($points)->values()->map(fn ($p, $i) => ($i ? 'L' : 'M') . $x($i) . ' ' . $y($p['value']))->implode(' ');
    // Si hay muchos puntos, solo se muestra una etiqueta cada tantos (menos aún en el celular)
    $step = (int) ceil($n / 10);
    $mobileStep = (int) ceil($n / 5);
@endphp
<div {{ $attributes }}>
    <div class="flex gap-2">
        {{-- Eje Y --}}
        <div class="relative h-48 w-8 shrink-0 text-right text-[10px] text-zinc-400 tabular-nums">
            @foreach($ticks as $t)
                <span class="absolute right-0 -translate-y-1/2" style="top: {{ $y($t) }}%">{{ $format($t) }}</span>
            @endforeach
        </div>

        <div class="min-w-0 flex-1">
            <div class="relative h-48">
                @foreach($ticks as $t)
                    <div class="absolute inset-x-0 border-t border-zinc-100 dark:border-zinc-800" style="top: {{ $y($t) }}%"></div>
                @endforeach

                @if($ref)
                    <div class="absolute inset-x-0 border-t-2 border-dashed border-zinc-300 dark:border-zinc-600" style="top: {{ $y($ref['value']) }}%"></div>
                    <span class="absolute right-0 -translate-y-full pb-0.5 text-[10px] text-zinc-500 dark:text-zinc-400" style="top: {{ $y($ref['value']) }}%">{{ $ref['label'] }}</span>
                @endif

                {{-- Zonas para el mouse: una columna por punto, con línea vertical al pasar --}}
                <div class="absolute inset-0 grid" style="grid-template-columns: repeat({{ max(1, $n) }}, minmax(0, 1fr))">
                    @foreach($points as $p)
                        <div tabindex="0" data-tip="{{ $p['tip'] }}" class="group relative cursor-default outline-none">
                            <div class="absolute inset-y-0 left-1/2 hidden border-l border-zinc-300 group-hover:block group-focus-visible:block dark:border-zinc-600"></div>
                        </div>
                    @endforeach
                </div>

                <svg class="pointer-events-none absolute inset-0 size-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                    <path d="{{ $path }}" fill="none" vector-effect="non-scaling-stroke" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" class="stroke-emerald-600 dark:stroke-emerald-500" />
                </svg>

                @foreach($points as $i => $p)
                    <span class="pointer-events-none absolute size-2 -translate-x-1/2 -translate-y-1/2 rounded-full bg-emerald-600 ring-2 ring-white dark:bg-emerald-500 dark:ring-zinc-900" style="left: {{ $x($i) }}%; top: {{ $y($p['value']) }}%"></span>
                @endforeach

                {{-- Etiqueta directa solo en el último punto --}}
                @if($n)
                    @php $last = end($points); @endphp
                    <span class="pointer-events-none absolute -translate-x-1/2 -translate-y-[160%] text-xs font-semibold tabular-nums" style="left: {{ $x($n - 1) }}%; top: {{ $y($last['value']) }}%">{{ $format($last['value']) }}</span>
                @endif
            </div>

            {{-- Eje X --}}
            <div class="mt-1.5 grid text-center text-[10px] text-zinc-400" style="grid-template-columns: repeat({{ max(1, $n) }}, minmax(0, 1fr))">
                @foreach($points as $i => $p)
                    <span @class([
                        'overflow-visible whitespace-nowrap',
                        'invisible' => $i % $step,
                        'max-sm:invisible' => $i % $mobileStep,
                    ])>{{ $p['label'] }}</span>
                @endforeach
            </div>
        </div>
    </div>
</div>
