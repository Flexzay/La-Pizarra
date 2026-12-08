<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Odd;
use Illuminate\Support\Collection;

/**
 * Value bets: una apuesta "tiene valor" cuando la casa paga más que la cuota justa.
 *   Valor esperado (EV) = probabilidad del modelo x cuota de la casa - 1
 *   Ej.: el modelo da 50% (cuota justa 2.00) y la casa paga 2.30 -> EV = 0.5 x 2.30 - 1 = +15%
 * Se pide un margen mínimo (MIN_EDGE) porque el modelo también se equivoca.
 */
class ValueBets
{
    public const MIN_EDGE = 0.05;

    /** Todos los mercados del partido con la probabilidad del modelo: [['key', 'group', 'label', 'p'], ...] */
    public function markets(Fixture $fixture): Collection
    {
        $mk = $fixture->prediction?->markets();
        if (! $mk) {
            return collect();
        }

        $home = $fixture->homeTeam->name;
        $away = $fixture->awayTeam->name;

        $rows = [
            ['1x2.1', 'Resultado', "Gana {$home}", $mk['1x2']['1']],
            ['1x2.X', 'Resultado', 'Empate', $mk['1x2']['X']],
            ['1x2.2', 'Resultado', "Gana {$away}", $mk['1x2']['2']],
            ['double.1X', 'Doble oportunidad', "{$home} o empate", $mk['double']['1X']],
            ['double.X2', 'Doble oportunidad', "{$away} o empate", $mk['double']['X2']],
            ['double.12', 'Doble oportunidad', 'No hay empate', $mk['double']['12']],
            ['btts.yes', 'Ambos marcan', 'Ambos marcan: sí', $mk['btts']['yes']],
            ['btts.no', 'Ambos marcan', 'Ambos marcan: no', $mk['btts']['no']],
        ];

        foreach ($mk['total'] as $key => $r) {
            $rows[] = ["total.{$key}.over", 'Goles', "Más de {$key} goles", $r['over']];
            $rows[] = ["total.{$key}.under", 'Goles', "Menos de {$key} goles", $r['under']];
        }

        return collect($rows)->map(fn ($r) => array_combine(['key', 'group', 'label', 'p'], $r));
    }

    /**
     * Compara con las cuotas descargadas de las casas (la mejor de todas para cada mercado).
     * Devuelve los mercados que tienen cuota, ordenados por valor esperado.
     */
    public function compare(Fixture $fixture): Collection
    {
        $odds = Odd::where('fixture_id', $fixture->id)->get()->groupBy('market');

        return $this->markets($fixture)
            ->filter(fn ($m) => $odds->has($m['key']))
            ->map(function ($m) use ($odds) {
                $best = $odds[$m['key']]->sortByDesc('odd')->first();
                $ev = $m['p'] * $best->odd - 1;

                return $m + [
                    'odd' => $best->odd,
                    'bookmaker' => $best->bookmaker,
                    'bookmakers' => $odds[$m['key']]->count(),
                    'fair' => $m['p'] > 0 ? 1 / $m['p'] : null,
                    'ev' => $ev,
                    'value' => $ev >= self::MIN_EDGE,
                ];
            })
            ->sortByDesc('ev')
            ->values();
    }

    /** Próximos partidos con al menos una apuesta con valor (para la página "Valor") */
    public function upcoming(int $days = 3): Collection
    {
        return Fixture::with(['homeTeam', 'awayTeam', 'league', 'prediction'])
            ->has('prediction')
            ->whereIn('id', Odd::select('fixture_id'))
            ->whereNotIn('status', [...Fixture::FINISHED, ...Fixture::LIVE])
            ->whereBetween('kickoff_at', [now(), now()->addDays($days)->endOfDay()])
            ->orderBy('kickoff_at')
            ->get()
            ->map(fn (Fixture $f) => ['fixture' => $f, 'bets' => $this->compare($f)->where('value', true)->values()])
            ->filter(fn ($row) => $row['bets']->isNotEmpty())
            ->values();
    }
}
