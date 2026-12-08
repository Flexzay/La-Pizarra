{{--
    Tabla de posiciones. highlight: ids de equipos a resaltar.
    Si las filas traen 'zone' (Champions, descenso...), se marca con una raya de color y se explica abajo.
--}}
@props(['rows', 'highlight' => []])
@php
    $tones = [
        'up' => 'bg-emerald-600',
        'mid' => 'bg-sky-600',
        'low' => 'bg-violet-500',
        'warn' => 'bg-amber-500',
        'down' => 'bg-red-600',
    ];
    $zones = collect($rows)->pluck('zone')->filter()->unique('label')->values();
@endphp
<div class="overflow-x-auto">
    <table class="w-full text-sm tabular-nums">
        <thead>
            <tr class="text-xs text-zinc-500 dark:text-zinc-400">
                <th class="w-8 px-3 pb-2 text-left font-normal">#</th>
                <th class="pb-2 text-left font-normal">Equipo</th>
                <th class="px-2 pb-2 text-center font-normal">PJ</th>
                <th class="hidden px-2 pb-2 text-center font-normal sm:table-cell">G</th>
                <th class="hidden px-2 pb-2 text-center font-normal sm:table-cell">E</th>
                <th class="hidden px-2 pb-2 text-center font-normal sm:table-cell">P</th>
                <th class="hidden px-2 pb-2 text-center font-normal md:table-cell">Goles</th>
                <th class="px-2 pb-2 text-center font-normal">DG</th>
                <th class="px-2 pb-2 text-center font-semibold">Pts</th>
                <th class="hidden px-3 pb-2 text-right font-normal md:table-cell">Forma</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                @php $zone = $r['zone'] ?? null; @endphp
                <tr @class([
                    'border-t border-zinc-100 dark:border-zinc-800',
                    'bg-emerald-50/60 dark:bg-emerald-500/5' => in_array($r['team']->id, $highlight),
                ])>
                    <td class="relative px-3 py-2 text-zinc-500 dark:text-zinc-400">
                        @if($zone)
                            <span class="absolute inset-y-1 left-0 w-1 rounded-r {{ $tones[$zone['tone']] }}" title="{{ $zone['label'] }}"></span>
                        @endif
                        {{ $r['position'] }}
                    </td>
                    <td class="py-2">
                        <a href="{{ route('teams.show', $r['team']) }}" class="flex items-center gap-2 hover:underline">
                            <x-team-badge :team="$r['team']" size="sm" />
                            <span class="truncate">{{ $r['team']->name }}</span>
                        </a>
                    </td>
                    <td class="px-2 py-2 text-center">{{ $r['played'] }}</td>
                    <td class="hidden px-2 py-2 text-center sm:table-cell">{{ $r['won'] }}</td>
                    <td class="hidden px-2 py-2 text-center sm:table-cell">{{ $r['drawn'] }}</td>
                    <td class="hidden px-2 py-2 text-center sm:table-cell">{{ $r['lost'] }}</td>
                    <td class="hidden px-2 py-2 text-center md:table-cell">{{ $r['gf'] }}:{{ $r['ga'] }}</td>
                    <td class="px-2 py-2 text-center">{{ $r['gd'] > 0 ? '+' : '' }}{{ $r['gd'] }}</td>
                    <td class="px-2 py-2 text-center font-semibold">{{ $r['pts'] }}</td>
                    <td class="hidden px-3 py-2 text-right md:table-cell"><x-form-badges :form="$r['form']" /></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@if($zones->isNotEmpty())
    <ul class="flex flex-wrap gap-x-4 gap-y-1 border-t border-zinc-100 px-5 pt-3 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
        @foreach($zones as $z)
            <li class="flex items-center gap-1.5"><span class="h-3 w-1 rounded {{ $tones[$z['tone']] }}"></span>{{ $z['label'] }}</li>
        @endforeach
    </ul>
@endif
