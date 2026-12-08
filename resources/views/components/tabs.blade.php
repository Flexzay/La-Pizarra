{{-- Pestañas con navegación real (cada una es su propia dirección: ?tab=goles) --}}
@props(['tabs', 'active', 'param' => 'tab'])
<nav {{ $attributes->class('flex gap-1 overflow-x-auto [scrollbar-width:none] rounded-xl border border-zinc-200 bg-white p-1 dark:border-zinc-800 dark:bg-zinc-900') }} aria-label="Secciones">
    @foreach($tabs as $key => [$label, $icon])
        <a href="{{ request()->fullUrlWithQuery([$param => $key]) }}" @if($active === $key) aria-current="page" @endif
           @class([
               'inline-flex flex-1 items-center justify-center gap-2 rounded-lg px-3 py-2 text-sm whitespace-nowrap transition',
               'bg-zinc-900 font-medium text-white dark:bg-zinc-100 dark:text-zinc-900' => $active === $key,
               'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100' => $active !== $key,
           ])>
            <x-icon :name="$icon" class="size-4" />{{ $label }}
        </a>
    @endforeach
</nav>
<script>
    // En el celular las pestañas se desplazan de lado: centra la activa para que se vea
    (nav => {
        const el = nav.querySelector('[aria-current]');
        if (el) nav.scrollLeft = el.offsetLeft - (nav.clientWidth - el.clientWidth) / 2;
    })(document.currentScript.previousElementSibling);
</script>
