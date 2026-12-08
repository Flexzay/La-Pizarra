{{--
    Cancha con las dos alineaciones: el visitante arriba (ataca hacia abajo) y el local abajo (ataca hacia arriba).
    Cada jugador muestra su número con los colores de su equipo, su calificación y sus goles, tarjetas o si salió.
    API-Football da la posición como "fila:columna" (fila 1 = arquero; columna 1 = banda izquierda del equipo).
--}}
@use('App\Support\Fmt')
@props(['fixture'])
@php
    $lineups = $fixture->lineups;
    $events = collect($fixture->events ?? []);

    // Marcas de cada jugador (por id): goles, tarjetas, minuto en que salió
    $marks = [];
    foreach ($events as $e) {
        $id = $e['player_id'];
        match ($e['type']) {
            'goal', 'penalty' => $marks[$id]['goals'] = ($marks[$id]['goals'] ?? 0) + 1,
            'own_goal' => $marks[$id]['own'] = ($marks[$id]['own'] ?? 0) + 1,
            'yellow' => $marks[$id]['card'] = $marks[$id]['card'] ?? 'yellow',
            'red', 'second_yellow' => $marks[$id]['card'] = $e['type'],
            'sub' => $marks[$id]['out'] = Fmt::minute($e),
            default => null,
        };
    }

    $place = function (array $xi, bool $top) {
        // Si la API no trae "fila:columna", se arma con el puesto: G=1, D=2, M=3, F=4
        if (collect($xi)->contains(fn ($p) => empty($p['grid']))) {
            $col = [];
            $xi = array_map(function ($p) use (&$col) {
                $row = ['G' => 1, 'D' => 2, 'M' => 3, 'F' => 4][$p['pos']] ?? 3;
                $col[$row] = ($col[$row] ?? 0) + 1;

                return ['grid' => $row . ':' . $col[$row]] + $p;
            }, $xi);
        }

        $rows = collect($xi)->groupBy(fn ($p) => (int) explode(':', $p['grid'])[0]);
        $rowCount = max(1, $rows->keys()->max());

        return collect($xi)->map(function ($p) use ($rows, $rowCount, $top) {
            [$r, $c] = array_map('intval', explode(':', $p['grid']));
            $inRow = $rows[$r]->count();
            $x = ($c - 0.5) / $inRow * 100;
            $y = 3 + ($r - 0.5) / $rowCount * 44;

            return $p + [
                'x' => $top ? 100 - $x : $x,   // el de arriba mira hacia abajo: su izquierda es nuestra derecha
                'y' => $top ? $y : 100 - $y,
            ];
        });
    };

    $ratingClass = fn (?float $r) => match (true) {
        $r === null => null,
        $r >= 7.5 => 'bg-emerald-600',
        $r >= 6.5 => 'bg-zinc-600',
        default => 'bg-orange-600',
    };

    $sides = [
        'away' => [$fixture->awayTeam, $lineups['away'] ?? null, true],
        'home' => [$fixture->homeTeam, $lineups['home'] ?? null, false],
    ];
@endphp

<div {{ $attributes->class('overflow-hidden rounded-xl bg-emerald-700 text-white dark:bg-emerald-900') }}>
    {{-- Visitante: nombre y formación --}}
    <div class="flex items-center justify-between bg-black/15 px-4 py-2 text-xs">
        <span class="font-medium">{{ $fixture->awayTeam->name }}</span>
        <span class="tabular-nums opacity-80">{{ $lineups['away']['formation'] ?? '' }}</span>
    </div>

    <div class="relative mx-auto aspect-[2/3] w-full max-w-md sm:aspect-[3/4]">
        {{-- Líneas de la cancha --}}
        <div class="pointer-events-none absolute inset-3 rounded-sm border-2 border-white/25">
            <div class="absolute inset-x-0 top-1/2 border-t-2 border-white/25"></div>
            <div class="absolute top-1/2 left-1/2 aspect-square w-[26%] -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white/25"></div>
            <div class="absolute top-0 left-1/2 h-[14%] w-[50%] -translate-x-1/2 border-2 border-t-0 border-white/25"></div>
            <div class="absolute top-0 left-1/2 h-[5%] w-[24%] -translate-x-1/2 border-2 border-t-0 border-white/25"></div>
            <div class="absolute bottom-0 left-1/2 h-[14%] w-[50%] -translate-x-1/2 border-2 border-b-0 border-white/25"></div>
            <div class="absolute bottom-0 left-1/2 h-[5%] w-[24%] -translate-x-1/2 border-2 border-b-0 border-white/25"></div>
        </div>

        @foreach($sides as [$team, $lineup, $top])
            @continue(! $lineup)
            @foreach($place($lineup['xi'], $top) as $p)
                @php
                    $gk = $p['pos'] === 'G';
                    $c = $lineup['colors'][$gk ? 'goalkeeper' : 'player'] ?? null;
                    $m = $marks[$p['id']] ?? [];
                @endphp
                <a href="{{ route('players.show', $p['id']) }}" class="group absolute flex w-20 -translate-x-1/2 -translate-y-1/2 flex-col items-center" style="left: {{ $p['x'] }}%; top: {{ $p['y'] }}%">
                    <div class="relative">
                        {{-- Foto con borde del color del equipo; si la foto no carga, queda el número --}}
                        <span class="relative flex size-10 items-center justify-center overflow-hidden rounded-full border-2 text-xs font-bold shadow"
                              style="background: {{ $c['bg'] ?? ($top ? '#ea580c' : '#18181b') }}; color: {{ $c['fg'] ?? '#fff' }}; border-color: {{ $c['bg'] ?? '#fff' }}">
                            {{ $p['number'] }}
                            <img src="{{ \App\Services\ApiFootball::playerPhoto($p['id']) }}" alt="" loading="lazy"
                                 class="absolute inset-0 size-full bg-zinc-200 object-cover object-top" onerror="this.remove()">
                        </span>

                        @if($p['rating'])
                            <span class="absolute -top-1.5 -right-4 rounded px-1 text-[9px] font-bold tabular-nums {{ $ratingClass($p['rating']) }}">{{ number_format($p['rating'], 1) }}</span>
                        @endif
                        @if(isset($m['card']))
                            <x-match.event-icon :type="$m['card']" class="absolute -top-1 -left-2.5 h-3! w-2!" />
                        @endif
                        @if(($m['goals'] ?? 0) + ($m['own'] ?? 0) > 0)
                            <span class="absolute -bottom-1.5 -left-4 flex items-center rounded-full bg-white px-0.5 text-[9px] font-bold text-zinc-900">
                                <x-icon name="ball" @class(['size-3', 'text-orange-600' => isset($m['own'])]) />{{ ($m['goals'] ?? 0) + ($m['own'] ?? 0) > 1 ? ($m['goals'] ?? 0) + ($m['own'] ?? 0) : '' }}
                            </span>
                        @endif
                        @isset($m['out'])
                            <span class="absolute -right-5 -bottom-1.5 flex items-center rounded bg-black/60 px-0.5 text-[8px] tabular-nums" title="Salió en el minuto {{ $m['out'] }}">
                                <x-icon name="arrow-down" class="size-2.5" />{{ rtrim($m['out'], "'") }}
                            </span>
                        @endisset
                    </div>
                    <span class="mt-1 max-w-full truncate rounded px-1 text-[10px] group-hover:underline leading-tight font-medium [text-shadow:0_1px_2px_rgb(0_0_0/0.6)]">
                        <span class="opacity-70">{{ $p['number'] }}</span> {{ Fmt::shortName($p['name']) }}@if($p['captain']) <span class="opacity-75">(C)</span>@endif
                    </span>
                </a>
            @endforeach
        @endforeach
    </div>

    {{-- Local: nombre y formación --}}
    <div class="flex items-center justify-between bg-black/15 px-4 py-2 text-xs">
        <span class="font-medium">{{ $fixture->homeTeam->name }}</span>
        <span class="tabular-nums opacity-80">{{ $lineups['home']['formation'] ?? '' }}</span>
    </div>
</div>
