@props(['icon' => 'calendar'])
<div {{ $attributes->class('flex flex-col items-center rounded-xl border border-dashed border-zinc-300 px-6 py-12 text-center dark:border-zinc-700') }}>
    <x-icon :name="$icon" class="mb-3 size-8 text-zinc-300 dark:text-zinc-600" />
    <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ $slot }}</div>
</div>
