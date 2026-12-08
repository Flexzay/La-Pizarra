{{--
    Calculadora de valor: eliges un mercado, escribes la cuota que paga tu casa de apuestas
    y te dice si tiene valor según la probabilidad del modelo.
    markets: colección de ValueBets::markets() -> ['key', 'group', 'label', 'p']
--}}
@props(['markets', 'minEdge' => 0.05])
@php $groups = collect($markets)->groupBy('group'); @endphp
<div {{ $attributes->class('value-calc') }} data-min-edge="{{ $minEdge }}">
    <div class="grid gap-3 sm:grid-cols-[1fr_9rem]">
        <label class="block">
            <span class="mb-1 block text-xs text-zinc-500 dark:text-zinc-400">Apuesta</span>
            <select data-market class="h-10 w-full rounded-lg border border-zinc-200 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900">
                @foreach($groups as $group => $items)
                    <optgroup label="{{ $group }}">
                        @foreach($items as $m)
                            <option value="{{ $m['p'] }}">{{ $m['label'] }} ({{ round($m['p'] * 100) }}%)</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </label>
        <label class="block">
            <span class="mb-1 block text-xs text-zinc-500 dark:text-zinc-400">Cuota de tu casa</span>
            <input data-odd type="number" inputmode="decimal" step="0.01" min="1.01" placeholder="Ej. 2.10"
                   class="h-10 w-full rounded-lg border border-zinc-200 bg-white px-3 text-sm tabular-nums dark:border-zinc-700 dark:bg-zinc-900">
        </label>
    </div>

    <div data-result class="mt-4 rounded-lg bg-zinc-50 p-4 text-sm dark:bg-zinc-800/50">
        <p class="text-zinc-500 dark:text-zinc-400">Escribe la cuota que te ofrecen para ver si vale la pena.</p>
    </div>
</div>

@once
    <script>
        document.addEventListener('input', e => {
            const box = e.target.closest('.value-calc');
            if (!box) return;
            const p = parseFloat(box.querySelector('[data-market]').value);
            const odd = parseFloat(String(box.querySelector('[data-odd]').value).replace(',', '.'));
            const out = box.querySelector('[data-result]');
            const minEdge = parseFloat(box.dataset.minEdge);
            const fair = 1 / p;

            if (!(odd > 1)) {
                out.innerHTML = `<p class="text-zinc-500 dark:text-zinc-400">Cuota justa según el modelo: <b class="text-zinc-900 dark:text-zinc-100">${fair.toFixed(2)}</b>. Escribe la cuota de tu casa para comparar.</p>`;
                return;
            }

            const ev = p * odd - 1;
            const pct = (ev * 100).toFixed(1).replace('-', '−');
            const [title, tone, text] = ev >= minEdge
                ? ['Tiene valor', 'text-emerald-700 dark:text-emerald-400', `La casa paga más que la cuota justa (${fair.toFixed(2)}). A la larga, apostando 100 en casos así ganarías unos ${Math.round(ev * 100)} en promedio.`]
                : ev >= 0
                    ? ['Valor muy pequeño', 'text-zinc-900 dark:text-zinc-100', `Está apenas por encima de la cuota justa (${fair.toFixed(2)}). El margen es tan pequeño que un error del modelo se lo come.`]
                    : ['No tiene valor', 'text-orange-700 dark:text-orange-400', `La casa paga menos de lo justo (${fair.toFixed(2)}). Para que valga la pena la cuota debería ser de al menos ${(fair * (1 + minEdge)).toFixed(2)}.`];

            out.innerHTML = `
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <p class="text-base font-semibold ${tone}">${title}</p>
                    <p class="tabular-nums text-zinc-500 dark:text-zinc-400">Valor esperado <b class="${tone}">${ev >= 0 ? '+' : ''}${pct}%</b></p>
                </div>
                <p class="mt-1 text-zinc-600 dark:text-zinc-400">${text}</p>`;
        });
        // Cambiar la apuesta también recalcula
        document.addEventListener('change', e => {
            if (e.target.matches('.value-calc [data-market]')) e.target.dispatchEvent(new Event('input', { bubbles: true }));
        });
    </script>
@endonce
