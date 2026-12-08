<x-layouts.app title="Cómo funciona">
    <div class="mx-auto max-w-2xl">
        <h1 class="text-2xl font-semibold tracking-tight">Cómo funciona</h1>
        <p class="mt-2 text-zinc-600 dark:text-zinc-400">
            La Pizarra calcula las probabilidades con un modelo estadístico público y muestra cuánto acierta.
            No vendemos pronósticos ni escondemos los fallos.
        </p>

        <div class="mt-8 space-y-3">
            <x-card title="1. Fuerza de cada equipo">
                <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                    Comparamos los goles que marca y recibe cada equipo (como local o como visitante) con el promedio de su liga.
                    Un equipo con ataque 1.30 marca un 30% más que el promedio. Con pocos partidos, el valor se acerca al promedio para que una racha corta no engañe.
                </p>
            </x-card>
            <x-card title="2. Goles esperados (xG)">
                <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                    Combinando el ataque de un equipo con la defensa del rival sale cuántos goles se esperan de cada uno, por ejemplo 1.8 contra 1.1.
                    Es un promedio: nadie marca 1.8 goles, por eso lo convertimos en probabilidades.
                </p>
            </x-card>
            <x-card title="3. Probabilidad de cada marcador">
                <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                    Con la distribución de Poisson calculamos la probabilidad de cada marcador (0-0, 1-0, 2-1…). Sumándolos salen todos los mercados:
                    1X2, doble oportunidad, ambos marcan y más/menos goles.
                </p>
            </x-card>
            <x-card title="4. Líneas .5, como las casas de apuestas">
                <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                    Las líneas terminan en .5 para que no haya empate en la apuesta:
                </p>
                <ul class="mt-2 space-y-1 text-sm text-zinc-600 dark:text-zinc-400">
                    <li><span class="font-medium text-zinc-900 dark:text-zinc-100">Más de 1.5</span> = 2 goles o más · <span class="font-medium text-zinc-900 dark:text-zinc-100">Menos de 1.5</span> = 0 o 1 gol</li>
                    <li><span class="font-medium text-zinc-900 dark:text-zinc-100">Más de 2.5</span> = 3 goles o más · <span class="font-medium text-zinc-900 dark:text-zinc-100">Menos de 2.5</span> = 0, 1 o 2 goles</li>
                </ul>
            </x-card>
            <x-card title="5. Cuota justa">
                <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                    La cuota justa es 1 ÷ probabilidad. Si el modelo da 50%, la cuota justa es 2.00.
                    Si una casa paga bastante más que la cuota justa, el modelo cree que esa apuesta tiene valor. Si paga menos, la casa se queda con la ventaja.
                </p>
            </x-card>
            <x-card title="6. Sin trampas">
                <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                    Cada pronóstico usa solo partidos jugados antes de ese encuentro. En <a href="{{ route('accuracy') }}" class="font-medium text-emerald-600 hover:underline dark:text-emerald-400">Aciertos</a>
                    puedes ver cuánto acierta el modelo, comparado con apostar siempre al local.
                </p>
            </x-card>
        </div>

        <p class="mt-8 rounded-xl bg-amber-50 p-4 text-sm leading-relaxed text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">
            Ningún modelo adivina el futuro. Las casas de apuestas también usan modelos y ajustan sus cuotas para ganar a largo plazo.
            Si apuestas, pon un límite y juega solo con dinero que puedas perder.
        </p>
    </div>
</x-layouts.app>
