@props(['href', 'active' => false, 'icon' => null, 'mobile' => false])
@if($mobile)
    <a href="{{ $href }}" @if($active) aria-current="page" @endif
       class="flex flex-col items-center gap-1 py-2 text-[11px] {{ $active ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-500 dark:text-zinc-400' }}">
        <x-icon :name="$icon" class="size-5" />
        {{ $slot }}
    </a>
@else
    <a href="{{ $href }}" @if($active) aria-current="page" @endif
       class="-mb-px inline-flex items-center gap-2 border-b-2 px-2.5 text-sm whitespace-nowrap transition lg:px-3 {{ $active ? 'border-emerald-500 font-medium text-zinc-900 dark:text-zinc-100' : 'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-900 dark:text-zinc-400 dark:hover:border-zinc-700 dark:hover:text-zinc-100' }}">
        @if($icon)<x-icon :name="$icon" class="size-4" />@endif
        {{ $slot }}
    </a>
@endif
