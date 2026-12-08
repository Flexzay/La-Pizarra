@use('App\Support\Fmt')
<x-layouts.app title="Apuestas con valor">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Apuestas con valor</h1>
        <p class="mt-1 max-w-2xl text-sm text-zinc-500 dark:text-zinc-400">
            Una apuesta tiene <b class="text-zinc-700 dark:text-zinc-300">valor</b> cuando la casa paga más que la cuota justa.
            No significa que vaya a salir: significa que, repetida muchas veces, a la larga da ganancia. Es lo que buscan los apostadores profesionales.
        </p>
    </div>

    {{-- Cómo se calcula --}}
    <div class="mb-6 grid gap-3 sm:grid-cols-3">
        @foreach([
            ['1', 'El modelo calcula la probabilidad', 'Ej.: gana el local 50%. La cuota justa es 1 ÷ 0.50 = 2.00.'],
            ['2', 'Miras la cuota de tu casa', 'Ej.: tu casa paga 2.30 por esa misma apuesta.'],
            ['3', 'Si paga más que lo justo, hay valor', 'Valor esperado = 0.50 × 2.30 − 1 = +15%. Pedimos al menos +' . round($minEdge * 100) . '%.'],
        ] as [$n, $title, $text])
            <x-card>
                <span class="inline-flex size-6 items-center justify-center rounded-full bg-zinc-900 text-xs font-semibold text-white dark:bg-zinc-100 dark:text-zinc-900">{{ $n }}</span>
                <p class="mt-2 text-sm font-medium">{{ $title }}</p>
                <p class="mt-1 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">{{ $text }}</p>
            </x-card>
        @endforeach
    </div>

    {{-- Valor encontrado automáticamente con las cuotas descargadas --}}
    <h2 class="mb-3 text-sm font-semibold">Próximos partidos con valor</h2>
    @forelse($rows as $row)
        @php $f = $row['fixture']; @endphp
        <x-card class="mb-3">
            <a href="{{ route('fixtures.show', $f) }}" class="mb-3 flex flex-wrap items-center gap-x-3 gap-y-1 hover:underline">
                <span class="font-medium">{{ $f->homeTeam->name }} vs {{ $f->awayTeam->name }}</span>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $f->league->name }} · {{ $f->localKickoff()->translatedFormat('D j M, H:i') }}</span>
            </a>
            <x-odds-table :rows="$row['bets']" />
        </x-card>
    @empty
        <x-empty-state icon="coins">
            @if($hasOdds)
                Ahora mismo ninguna cuota de los próximos partidos supera la cuota justa por más de {{ round($minEdge * 100) }}%.
            @else
                Todavía no hay cuotas de casas de apuestas descargadas. Se buscan para los partidos de los próximos días con
                <code class="rounded bg-zinc-100 px-1 dark:bg-zinc-800">php artisan football:odds</code>.
                Con el plan gratis de la API solo hay partidos de temporadas pasadas, que ya no tienen cuotas.
                Mientras tanto, usa la calculadora con la cuota de tu casa.
            @endif
        </x-empty-state>
    @endforelse

    {{-- Calculadora --}}
    @if($example)
        <x-card title="Calculadora de valor" class="mt-6" :subtitle="$example->homeTeam->name . ' vs ' . $example->awayTeam->name">
            <x-value-calculator :markets="$exampleMarkets" :min-edge="$minEdge" />
            <p class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">
                Cada partido tiene su calculadora en la pestaña <b>Resumen</b>. <a href="{{ route('fixtures.show', $example) }}" class="font-medium text-emerald-600 hover:underline dark:text-emerald-400">Ir a este partido →</a>
            </p>
        </x-card>
    @endif

    <p class="mt-6 text-xs text-zinc-400">
        Las probabilidades son estimaciones, no garantías. Que una apuesta tenga valor no asegura que se gane. Si apuestas, hazlo con responsabilidad. +18.
    </p>
</x-layouts.app>
