{{-- Ícono de una incidencia: gol, autogol, penal, tarjetas, cambio o VAR --}}
@props(['type'])
@switch($type)
    @case('goal')
    @case('penalty')
        <x-icon name="ball" {{ $attributes->class('size-4 shrink-0 text-zinc-900 dark:text-zinc-100') }} />
        @break
    @case('own_goal')
        <x-icon name="ball" {{ $attributes->class('size-4 shrink-0 text-orange-600') }} />
        @break
    @case('missed_penalty')
        <x-icon name="x" {{ $attributes->class('size-4 shrink-0 text-zinc-400') }} />
        @break
    @case('yellow')
        <span {{ $attributes->class('inline-block h-4 w-3 shrink-0 rounded-[2px] bg-yellow-400') }} aria-label="Amarilla"></span>
        @break
    @case('red')
        <span {{ $attributes->class('inline-block h-4 w-3 shrink-0 rounded-[2px] bg-red-600') }} aria-label="Roja"></span>
        @break
    @case('second_yellow')
        <span {{ $attributes->class('relative inline-block h-4 w-4 shrink-0') }} aria-label="Doble amarilla">
            <span class="absolute top-0 left-0 h-3.5 w-2.5 rounded-[2px] bg-yellow-400"></span>
            <span class="absolute right-0 bottom-0 h-3.5 w-2.5 rounded-[2px] bg-red-600 ring-1 ring-white dark:ring-zinc-900"></span>
        </span>
        @break
    @case('sub')
        <span {{ $attributes->class('inline-flex shrink-0 flex-col -space-y-1.5 leading-none') }} aria-label="Cambio">
            <x-icon name="arrow-up" class="size-3 text-emerald-600 dark:text-emerald-400" />
            <x-icon name="arrow-down" class="size-3 text-zinc-400" />
        </span>
        @break
    @default
        <span {{ $attributes->class('shrink-0 rounded bg-zinc-200 px-1 text-[9px] font-bold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300') }}>VAR</span>
@endswitch
