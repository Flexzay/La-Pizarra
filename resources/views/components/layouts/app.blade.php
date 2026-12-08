@props(['title' => null])
@php
    $nav = [
        ['fixtures.index', 'Partidos', 'ball', 'fixtures.*'],
        ['leagues.index', 'Ligas', 'trophy', 'leagues.*'],
        ['value.index', 'Valor', 'coins', 'value.*'],
        ['accuracy', 'Aciertos', 'chart', 'accuracy'],
        ['about', 'Cómo funciona', 'info', 'about'],
    ];
@endphp
<!DOCTYPE html>
<html lang="es" class="h-full dark:scheme-dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title . ' · ' : '' }}La Pizarra — estadísticas y probabilidades de fútbol</title>
    <meta name="description" content="Resultados, estadísticas y probabilidades de fútbol gratis: 1X2, más/menos goles, ambos marcan y cuotas justas.">
    <script>
        // Modo oscuro: se aplica antes de pintar para que no "parpadee"
        (function () {
            var saved = localStorage.getItem('theme');
            if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
            window.toggleTheme = function () {
                var dark = document.documentElement.classList.toggle('dark');
                localStorage.setItem('theme', dark ? 'dark' : 'light');
            };
            // Cierra el menú del usuario al hacer clic fuera
            document.addEventListener('click', function (e) {
                document.querySelectorAll('details[data-menu][open]').forEach(function (d) {
                    if (!d.contains(e.target)) d.removeAttribute('open');
                });
            });
            // Oculta el mensaje verde después de 5 segundos
            document.addEventListener('DOMContentLoaded', function () {
                setTimeout(function () { var f = document.querySelector('[data-flash]'); if (f) f.remove(); }, 5000);
            });
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
    <header class="sticky top-0 z-30 border-b border-zinc-200/80 bg-white/90 backdrop-blur dark:border-zinc-800/80 dark:bg-zinc-950/90">
        <div class="mx-auto flex h-16 max-w-5xl items-center gap-3 px-4">
            <a href="{{ route('fixtures.index') }}" class="flex items-center gap-2.5">
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm shadow-emerald-600/30">
                    <x-icon name="ball" class="size-[18px]" />
                </span>
                <span class="leading-tight">
                    <span class="block font-semibold tracking-tight">La Pizarra</span>
                    <span class="hidden text-[11px] whitespace-nowrap text-zinc-500 dark:text-zinc-400 sm:block md:hidden xl:block">Estadísticas y probabilidades</span>
                </span>
            </a>

            <nav class="ml-2 hidden h-16 items-stretch md:flex lg:ml-6">
                @foreach($nav as [$route, $label, $icon, $pattern])
                    <x-nav-link :href="route($route)" :icon="$icon" :active="request()->routeIs($pattern)">{{ $label }}</x-nav-link>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-1.5">
                <form method="GET" action="{{ route('search') }}" class="relative hidden lg:block" role="search">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar equipo o liga"
                           class="h-9 w-52 rounded-lg border border-zinc-200 bg-zinc-50 pr-3 pl-9 text-sm placeholder:text-zinc-400 focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-zinc-800 dark:bg-zinc-900 dark:focus:bg-zinc-900">
                </form>
                <a href="{{ route('search') }}" aria-label="Buscar"
                   class="inline-flex size-9 items-center justify-center rounded-lg text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100 lg:hidden">
                    <x-icon name="search" class="size-[18px]" />
                </a>
                <x-theme-toggle />
                <x-user-menu />
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-5xl flex-1 px-4 pt-6 pb-10">
        @if(session('status'))
            <div data-flash role="status" class="mb-5 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                <x-icon name="check" class="size-4 shrink-0" />
                <span class="flex-1">{{ session('status') }}</span>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Cerrar" class="opacity-60 hover:opacity-100"><x-icon name="x" class="size-4" /></button>
            </div>
        @endif
        {{ $slot }}
    </main>

    <footer class="border-t border-zinc-200 pb-24 dark:border-zinc-800 md:pb-0">
        <div class="mx-auto flex max-w-5xl flex-col gap-3 px-4 py-6 text-xs text-zinc-500 dark:text-zinc-400 md:flex-row md:items-center md:justify-between">
            <div class="max-w-xl space-y-1.5">
                <p class="leading-relaxed">
                    Las probabilidades son estimaciones de un modelo estadístico, no garantías.
                    Si apuestas, hazlo con responsabilidad y solo con dinero que puedas perder. +18.
                </p>
                <p>
                    © {{ date('Y') }} La Pizarra · Desarrollado por
                    <span class="font-medium text-zinc-700 dark:text-zinc-200">Ricardo Rivera</span>
                </p>
            </div>
            <nav class="flex gap-4">
                @foreach($nav as [$route, $label])
                    <a href="{{ route($route) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100">{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </footer>

    {{-- Navegación inferior en el celular --}}
    @php
        $mobileNav = $nav;
        array_splice($mobileNav, 2, 0, [['favorites.index', 'Favoritos', 'star', 'favorites.*']]);
    @endphp
    <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-6 border-t border-zinc-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/95 md:hidden">
        @foreach($mobileNav as [$route, $label, $icon, $pattern])
            <x-nav-link mobile :href="route($route)" :icon="$icon" :active="request()->routeIs($pattern)">
                {{ $label === 'Cómo funciona' ? 'Info' : $label }}
            </x-nav-link>
        @endforeach
    </nav>

    {{-- Tooltip de las gráficas: cualquier elemento con data-tip="..." lo muestra al pasar el mouse o con el teclado --}}
    <div id="chart-tip" role="tooltip" class="pointer-events-none fixed z-50 hidden max-w-60 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-xs whitespace-pre-line text-zinc-700 shadow-lg dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200"></div>
    <script>
        (() => {
            const tip = document.getElementById('chart-tip');
            const place = (x, y) => {
                const w = tip.offsetWidth, h = tip.offsetHeight;
                tip.style.left = Math.min(Math.max(8, x - w / 2), innerWidth - w - 8) + 'px';
                tip.style.top = (y - h - 12 < 8 ? y + 16 : y - h - 12) + 'px';
            };
            const show = (el, x, y) => { tip.textContent = el.dataset.tip; tip.classList.remove('hidden'); place(x, y); };
            const hide = () => tip.classList.add('hidden');
            document.addEventListener('pointermove', e => {
                const el = e.target.closest?.('[data-tip]');
                el ? show(el, e.clientX, e.clientY) : hide();
            });
            document.addEventListener('focusin', e => {
                const el = e.target.closest?.('[data-tip]');
                if (!el) return hide();
                const r = el.getBoundingClientRect();
                show(el, r.left + r.width / 2, r.top);
            });
            document.addEventListener('focusout', hide);
            addEventListener('scroll', hide, { passive: true });
        })();
    </script>
</body>
</html>
