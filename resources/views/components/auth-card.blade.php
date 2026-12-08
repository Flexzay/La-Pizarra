@props(['title', 'subtitle' => null])
<div class="mx-auto max-w-sm py-6">
    <div class="mb-6 text-center">
        <span class="mx-auto mb-4 inline-flex size-12 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-sm shadow-emerald-600/30">
            <x-icon name="ball" class="size-6" />
        </span>
        <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        @if($subtitle)
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $subtitle }}</p>
        @endif
    </div>
    <div class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
        {{ $slot }}
    </div>
    @isset($footer)
        <p class="mt-4 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ $footer }}</p>
    @endisset
</div>
