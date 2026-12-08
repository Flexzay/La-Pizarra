{{--
    Compara dos rendimientos de TeamStats::split(): por ejemplo "en casa" vs "de visita",
    o el local jugando en casa vs el visitante jugando fuera.
    left / right: el arreglo de split(); leftLabel / rightLabel: títulos de cada columna.
--}}
@use('App\Support\Fmt')
@props(['left', 'right', 'leftLabel', 'rightLabel'])
@php
    $rows = [
        ['Puntos por partido', 'ppg', fn ($v) => Fmt::dec($v, 2), true],
        ['Goles a favor', 'goals_for', fn ($v) => Fmt::dec($v), true],
        ['Goles en contra', 'goals_against', fn ($v) => Fmt::dec($v), false],
        ['Valla invicta', 'clean_sheets', fn ($v) => Fmt::pct($v), true],
        ['Más de 2.5 goles', 'over_2_5', fn ($v) => Fmt::pct($v), null],
        ['Ambos marcan', 'btts', fn ($v) => Fmt::pct($v), null],
        ['Corners a favor', 'corners', fn ($v) => Fmt::dec($v), null],
    ];
@endphp
<div {{ $attributes }}>
    <div class="mb-2 grid grid-cols-[1fr_auto_1fr] items-end gap-3 text-xs">
        <div>
            <p class="font-medium">{{ $leftLabel }}</p>
            @if($left)<p class="text-zinc-500 tabular-nums dark:text-zinc-400">{{ $left['games'] }} PJ · {{ $left['won'] }}G {{ $left['drawn'] }}E {{ $left['lost'] }}P</p>@endif
        </div>
        <span></span>
        <div class="text-right">
            <p class="font-medium">{{ $rightLabel }}</p>
            @if($right)<p class="text-zinc-500 tabular-nums dark:text-zinc-400">{{ $right['games'] }} PJ · {{ $right['won'] }}G {{ $right['drawn'] }}E {{ $right['lost'] }}P</p>@endif
        </div>
    </div>

    <table class="w-full text-sm tabular-nums">
        @foreach($rows as [$label, $key, $fmt, $higherIsBetter])
            @php
                $l = $left[$key] ?? null;
                $r = $right[$key] ?? null;
                $better = ($higherIsBetter === null || $l === null || $r === null || $l == $r) ? null
                    : (($l > $r) === $higherIsBetter ? 'left' : 'right');
            @endphp
            @continue($l === null && $r === null)
            <tr class="border-t border-zinc-100 dark:border-zinc-800">
                <td @class(['py-2', 'font-semibold' => $better === 'left'])>{{ $l === null ? '—' : $fmt($l) }}</td>
                <td class="py-2 text-center text-xs text-zinc-500 dark:text-zinc-400">{{ $label }}</td>
                <td @class(['py-2 text-right', 'font-semibold' => $better === 'right'])>{{ $r === null ? '—' : $fmt($r) }}</td>
            </tr>
        @endforeach
    </table>
</div>
