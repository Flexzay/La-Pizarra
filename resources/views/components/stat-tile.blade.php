@props(['label', 'value', 'hint' => null, 'highlight' => false])
<div {{ $attributes->class('rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800/50') }}>
    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $label }}</p>
    <p @class(['mt-0.5 text-lg font-semibold tabular-nums', 'text-emerald-600 dark:text-emerald-400' => $highlight])>{{ $value }}</p>
    @if($hint)
        <p class="text-[11px] text-zinc-400 dark:text-zinc-500">{{ $hint }}</p>
    @endif
</div>
