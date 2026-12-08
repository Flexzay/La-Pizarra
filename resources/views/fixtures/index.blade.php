@php
    $link = fn (array $params) => route('fixtures.index', array_filter($params + ['liga' => $leagueId, 'mios' => $mine ? 1 : null]));
    $chip = 'inline-flex h-9 items-center rounded-lg border px-3.5 text-sm whitespace-nowrap transition';
    $on = 'border-zinc-900 bg-zinc-900 text-white dark:border-zinc-100 dark:bg-zinc-100 dark:text-zinc-900';
    $off = 'border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-50 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800';
    $total = $groups->flatten()->count();
@endphp

<x-layouts.app title="Partidos">
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Partidos</h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                Probabilidades 1X2, más/menos goles y ambos marcan para cada partido.
            </p>
        </div>

        <form method="GET" action="{{ route('fixtures.index') }}" class="flex flex-wrap items-center gap-2">
            <a href="{{ $link([]) }}" class="{{ $chip }} {{ ! $live && $isToday ? $on : $off }}">Hoy</a>
            <a href="{{ $link(['dia' => 'vivo']) }}" class="{{ $chip }} {{ $live ? $on : $off }}">
                <span class="mr-1.5 size-1.5 rounded-full bg-red-500"></span>En vivo
            </a>
            @auth
                <a href="{{ route('fixtures.index', array_filter(['liga' => $leagueId, 'fecha' => $date->toDateString(), 'mios' => $mine ? null : 1])) }}"
                   class="{{ $chip }} {{ $mine ? $on : $off }}">
                    <x-icon name="star" class="mr-1.5 size-3.5 text-amber-500" :fill="$mine ? 'currentColor' : 'none'" />Mis equipos
                </a>
                @if($mine)<input type="hidden" name="mios" value="1">@endif
            @endauth
            <x-league-select :leagues="$leagues" :selected="$leagueId" />
            <input type="date" name="fecha" value="{{ $date->toDateString() }}" onchange="this.form.submit()" aria-label="Elegir fecha"
                   class="h-9 rounded-lg border border-zinc-200 bg-white px-3 text-sm text-zinc-700 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200">
        </form>
    </div>

    @unless($live)
        <div class="mb-5 flex items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-white px-2 py-1.5 dark:border-zinc-800 dark:bg-zinc-900">
            <a href="{{ $prevDate ? $link(['fecha' => $prevDate]) : '#' }}"
               @class(['inline-flex items-center gap-1 rounded-lg px-2 py-1.5 text-sm', 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800' => $prevDate, 'pointer-events-none text-zinc-300 dark:text-zinc-700' => ! $prevDate])>
                <x-icon name="chevron-left" class="size-4" /> <span class="hidden sm:inline">Anterior</span>
            </a>
            <div class="text-center">
                <p class="text-sm font-medium first-letter:uppercase">{{ $date->translatedFormat('l j \d\e F \d\e Y') }}</p>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $total }} {{ $total === 1 ? 'partido' : 'partidos' }}</p>
            </div>
            <a href="{{ $nextDate ? $link(['fecha' => $nextDate]) : '#' }}"
               @class(['inline-flex items-center gap-1 rounded-lg px-2 py-1.5 text-sm', 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800' => $nextDate, 'pointer-events-none text-zinc-300 dark:text-zinc-700' => ! $nextDate])>
                <span class="hidden sm:inline">Siguiente</span> <x-icon name="chevron-right" class="size-4" />
            </a>
        </div>
    @endunless

    @forelse($groups as $fixtures)
        @php $league = $fixtures->first()->league; @endphp
        <section class="mb-8">
            <a href="{{ route('leagues.show', $league) }}" class="mb-3 inline-flex items-center gap-2 text-xs font-medium uppercase tracking-wide text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100">
                @if($league->logo)<img src="{{ $league->logo }}" alt="" class="size-4 object-contain dark:rounded-sm dark:bg-white dark:p-px">@endif
                {{ $league->countryName() }} · {{ $league->name }}
                <x-icon name="chevron-right" class="size-3.5" />
            </a>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($fixtures as $f)
                    <x-match-card :fixture="$f" />
                @endforeach
            </div>
        </section>
    @empty
        <x-empty-state>
            <p>{{ $live ? 'No hay partidos en vivo ahora mismo.' : 'No hay partidos este día.' }}</p>
            @if(! $live && ($prevDate || $nextDate))
                <p class="mt-3 flex justify-center gap-4">
                    @if($prevDate)<a href="{{ $link(['fecha' => $prevDate]) }}" class="font-medium text-emerald-600 hover:underline dark:text-emerald-400">&larr; Fecha anterior con partidos</a>@endif
                    @if($nextDate)<a href="{{ $link(['fecha' => $nextDate]) }}" class="font-medium text-emerald-600 hover:underline dark:text-emerald-400">Siguiente con partidos &rarr;</a>@endif
                </p>
            @endif
        </x-empty-state>
    @endforelse
</x-layouts.app>
