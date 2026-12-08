@props(['fixture'])
@if($fixture->isLive())
    <span {{ $attributes->class('inline-flex items-center gap-1.5 font-medium text-red-600 dark:text-red-400') }}>
        <span class="size-1.5 animate-pulse rounded-full bg-current"></span>{{ $fixture->statusLabel() }}
    </span>
@elseif($fixture->isFinished())
    <span {{ $attributes->class('text-zinc-500 dark:text-zinc-400') }}>Final</span>
@else
    <span {{ $attributes->class('font-medium text-zinc-700 dark:text-zinc-300') }}>{{ $fixture->statusLabel() }}</span>
@endif
