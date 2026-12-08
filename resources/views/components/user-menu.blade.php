{{-- Menú del usuario en el header (o botón "Ingresar" si no hay sesión) --}}
@auth
    <details data-menu class="relative">
        <summary class="flex size-9 cursor-pointer list-none items-center justify-center rounded-full bg-emerald-100 text-sm font-semibold text-emerald-800 transition hover:ring-2 hover:ring-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 [&::-webkit-details-marker]:hidden"
                 aria-label="Menú de {{ auth()->user()->name }}">
            {{ auth()->user()->initials() }}
        </summary>
        <div class="absolute right-0 mt-2 w-60 rounded-xl border border-zinc-200 bg-white p-1.5 shadow-lg dark:border-zinc-800 dark:bg-zinc-900">
            <div class="border-b border-zinc-100 px-3 py-2.5 dark:border-zinc-800">
                <p class="truncate text-sm font-medium">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ auth()->user()->email }}</p>
            </div>
            <a href="{{ route('favorites.index') }}" class="mt-1 flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
                <x-icon name="star" class="size-4 text-amber-500" /> Mis favoritos
                <span class="ml-auto text-xs text-zinc-400">{{ count(auth()->user()->favoriteTeamIds()) }}</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800">
                    <x-icon name="logout" class="size-4" /> Cerrar sesión
                </button>
            </form>
        </div>
    </details>
@else
    <a href="{{ route('login') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-zinc-900 px-3.5 text-sm font-medium text-white hover:bg-zinc-700 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-300">
        <x-icon name="user" class="size-4" /><span class="hidden sm:inline">Ingresar</span>
    </a>
@endauth
