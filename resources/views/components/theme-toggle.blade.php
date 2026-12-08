<button type="button" onclick="window.toggleTheme()" aria-label="Cambiar entre modo claro y oscuro" title="Modo claro / oscuro"
        {{ $attributes->class('inline-flex size-9 items-center justify-center rounded-lg text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100') }}>
    <x-icon name="moon" class="size-[18px] dark:hidden" />
    <x-icon name="sun" class="hidden size-[18px] dark:block" />
</button>
