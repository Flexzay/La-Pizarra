{{-- Cuotas de las casas vs cuota justa. rows: ValueBets::compare() --}}
@use('App\Support\Fmt')
@props(['rows'])
<div class="overflow-x-auto">
    <table class="w-full text-sm tabular-nums">
        <thead class="text-xs text-zinc-500 dark:text-zinc-400">
            <tr>
                <th class="pb-2 text-left font-normal">Apuesta</th>
                <th class="px-2 pb-2 text-right font-normal">Modelo</th>
                <th class="px-2 pb-2 text-right font-normal">Cuota justa</th>
                <th class="px-2 pb-2 text-right font-normal">Mejor cuota</th>
                <th class="pb-2 text-right font-normal">Valor</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
                <tr class="border-t border-zinc-100 dark:border-zinc-800">
                    <td class="py-2">
                        {{ $r['label'] }}
                        <span class="block text-[11px] text-zinc-400">{{ $r['bookmaker'] }}@if($r['bookmakers'] > 1) · mejor de {{ $r['bookmakers'] }} casas @endif</span>
                    </td>
                    <td class="px-2 py-2 text-right">{{ Fmt::pct($r['p']) }}</td>
                    <td class="px-2 py-2 text-right text-zinc-500 dark:text-zinc-400">{{ Fmt::dec($r['fair'], 2) }}</td>
                    <td class="px-2 py-2 text-right font-medium">{{ Fmt::dec($r['odd'], 2) }}</td>
                    <td class="py-2 text-right">
                        <span @class([
                            'inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-semibold',
                            'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' => $r['value'],
                            'text-zinc-500 dark:text-zinc-400' => ! $r['value'],
                        ])>
                            @if($r['value'])<x-icon name="check" class="size-3" />@endif{{ $r['ev'] >= 0 ? '+' : '' }}{{ Fmt::dec($r['ev'] * 100) }}%
                        </span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
