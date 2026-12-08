{{-- Tabla Más de / Menos de con líneas .5 y cuota justa --}}
@props(['rows', 'unit' => 'goles'])
@use('App\Support\Fmt')
<table class="w-full text-sm tabular-nums">
    <thead>
        <tr class="text-xs text-zinc-500 dark:text-zinc-400">
            <th class="pb-2 text-left font-normal">Línea</th>
            <th class="pb-2 text-right font-normal">Más de</th>
            <th class="hidden pb-2 text-right font-normal sm:table-cell">Cuota</th>
            <th class="pb-2 text-right font-normal">Menos de</th>
            <th class="hidden pb-2 text-right font-normal sm:table-cell">Cuota</th>
        </tr>
    </thead>
    <tbody>
        @foreach($rows as $r)
            <tr class="border-t border-zinc-100 dark:border-zinc-800">
                <td class="py-2">
                    <span class="font-medium">{{ Fmt::line($r['line']) }}</span>
                    <span class="text-xs text-zinc-400 dark:text-zinc-500">{{ $unit }}</span>
                </td>
                <td class="py-2 text-right"><x-prob-value :p="$r['over']" /></td>
                <td class="hidden py-2 text-right text-zinc-500 dark:text-zinc-400 sm:table-cell">{{ Fmt::odds($r['over']) }}</td>
                <td class="py-2 text-right"><x-prob-value :p="$r['under']" /></td>
                <td class="hidden py-2 text-right text-zinc-500 dark:text-zinc-400 sm:table-cell">{{ Fmt::odds($r['under']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
