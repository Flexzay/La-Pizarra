{{--
    Botón de estrella para seguir un equipo.
    Sin sesión lleva a "Ingresar". Uso: <x-favorite-button :team="$team" /> o con label para mostrar texto.
--}}
@props(['team', 'label' => false])
@php
    $user = auth()->user();
    $on = $user?->isFavorite($team) ?? false;
    $classes = 'inline-flex items-center justify-center gap-1.5 rounded-lg text-sm transition ' . ($label ? 'h-9 border px-3 ' : 'size-8 ')
        . ($on
            ? 'border-amber-300 text-amber-500 hover:bg-amber-50 dark:border-amber-500/40 dark:hover:bg-amber-500/10'
            : 'border-zinc-200 text-zinc-400 hover:bg-zinc-100 hover:text-amber-500 dark:border-zinc-800 dark:hover:bg-zinc-800');
    $title = $on ? "Dejar de seguir a {$team->name}" : "Seguir a {$team->name}";
@endphp
@if($user)
    <form method="POST" action="{{ route('favorites.toggle', $team) }}" {{ $attributes->class('inline') }}>
        @csrf
        <button type="submit" class="{{ $classes }}" title="{{ $title }}" aria-label="{{ $title }}" aria-pressed="{{ $on ? 'true' : 'false' }}">
            <x-icon name="star" class="size-4" :fill="$on ? 'currentColor' : 'none'" />
            @if($label)<span>{{ $on ? 'Siguiendo' : 'Seguir' }}</span>@endif
        </button>
    </form>
@else
    <a href="{{ route('login') }}" {{ $attributes->class($classes) }} title="Ingresa para seguir equipos" aria-label="Ingresa para seguir a {{ $team->name }}">
        <x-icon name="star" class="size-4" />
        @if($label)<span>Seguir</span>@endif
    </a>
@endif
