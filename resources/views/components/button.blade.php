@props(['variant' => 'primary'])
<button {{ $attributes->merge(['type' => 'submit'])->class([
    'inline-flex h-11 w-full items-center justify-center rounded-lg px-4 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-emerald-500/30',
    'bg-emerald-600 text-white hover:bg-emerald-700' => $variant === 'primary',
    'border border-zinc-200 hover:bg-zinc-100 dark:border-zinc-800 dark:hover:bg-zinc-800' => $variant === 'secondary',
]) }}>
    {{ $slot }}
</button>
