<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\FixtureStat;
use Illuminate\Support\Collection;

/**
 * Pronóstico de corners y tarjetas con el mismo método que los goles (Poisson):
 *   corners esperados del local = (corners que saca el local) x (corners que permite el visitante) / promedio de la liga
 * Usa solo partidos ANTERIORES con estadísticas descargadas. Los equipos con pocos datos se "suavizan" hacia el promedio.
 */
class CornersCards
{
    public const MIN_GAMES = 3;     // mínimo de partidos con estadísticas por equipo
    private const LOOKBACK = 10;
    private const SHRINK = 3.0;     // como sumar 3 partidos "promedio" a cada equipo

    public const CORNER_LINES = [7.5, 8.5, 9.5, 10.5, 11.5];
    public const TEAM_CORNER_LINES = [2.5, 3.5, 4.5, 5.5, 6.5];
    public const CARD_LINES = [2.5, 3.5, 4.5, 5.5, 6.5];

    /** null si no hay datos suficientes */
    public function for(Fixture $fixture): ?array
    {
        $home = $this->profile($fixture->home_team_id, $fixture);
        $away = $this->profile($fixture->away_team_id, $fixture);

        if (! $home || ! $away) {
            return null;
        }

        $league = $this->leagueAverages($fixture);

        $shrink = fn (float $value, int $n, float $avg) => ($value * $n + $avg * self::SHRINK) / ($n + self::SHRINK);
        $expected = function (string $for, string $against, float $avg) use ($home, $away, $shrink) {
            $h = $shrink($home[$for], $home['n'], $avg) * $shrink($away[$against], $away['n'], $avg) / $avg;
            $a = $shrink($away[$for], $away['n'], $avg) * $shrink($home[$against], $home['n'], $avg) / $avg;

            return [$h, $a];
        };

        [$hc, $ac] = $expected('corners_for', 'corners_against', $league['corners']);
        [$hy, $ay] = $expected('cards_for', 'cards_against', $league['cards']);

        return [
            'sample' => min($home['n'], $away['n']),
            'corners' => [
                'home' => $hc, 'away' => $ac,
                'total' => $this->overUnder($hc + $ac, self::CORNER_LINES),
                'home_lines' => $this->overUnder($hc, self::TEAM_CORNER_LINES),
                'away_lines' => $this->overUnder($ac, self::TEAM_CORNER_LINES),
                'more' => $this->moreThan($hc, $ac),
            ],
            'cards' => [
                'home' => $hy, 'away' => $ay,
                'total' => $this->overUnder($hy + $ay, self::CARD_LINES),
                'more' => $this->moreThan($hy, $ay),
            ],
        ];
    }

    /** Promedios del equipo en sus últimos partidos con estadísticas, antes de este partido */
    private function profile(int $teamId, Fixture $before): ?array
    {
        $games = Fixture::with('stats')
            ->finished()
            ->has('stats', '=', 2)
            ->where('kickoff_at', '<', $before->kickoff_at)
            ->where(fn ($q) => $q->where('home_team_id', $teamId)->orWhere('away_team_id', $teamId))
            ->orderByDesc('kickoff_at')
            ->limit(self::LOOKBACK)
            ->get();

        if ($games->count() < self::MIN_GAMES) {
            return null;
        }

        $own = fn (Fixture $f) => $f->stats->firstWhere('team_id', $teamId);
        $rival = fn (Fixture $f) => $f->stats->firstWhere('team_id', '!=', $teamId);
        $cards = fn (?FixtureStat $s) => (int) $s?->yellow_cards + (int) $s?->red_cards;

        return [
            'n' => $games->count(),
            'corners_for' => $games->avg(fn ($f) => (int) $own($f)?->corners),
            'corners_against' => $games->avg(fn ($f) => (int) $rival($f)?->corners),
            'cards_for' => $games->avg(fn ($f) => $cards($own($f))),
            'cards_against' => $games->avg(fn ($f) => $cards($rival($f))), // tarjetas que le sacan al rival
        ];
    }

    /** Corners y tarjetas promedio por equipo y partido en la liga (o valores típicos si hay pocos datos) */
    private function leagueAverages(Fixture $fixture): array
    {
        $stats = FixtureStat::whereIn('fixture_id', Fixture::where('league_id', $fixture->league_id)
            ->where('kickoff_at', '<', $fixture->kickoff_at)->select('id'))
            ->get(['corners', 'yellow_cards', 'red_cards']);

        if ($stats->count() < 20) {
            return ['corners' => 5.0, 'cards' => 2.2]; // promedios típicos de las grandes ligas
        }

        return [
            'corners' => max(1.0, (float) $stats->avg('corners')),
            'cards' => max(0.5, (float) $stats->avg(fn ($s) => (int) $s->yellow_cards + (int) $s->red_cards)),
        ];
    }

    private function overUnder(float $lambda, array $lines): Collection
    {
        $cdf = $this->cdf($lambda, (int) max($lines) + 1);

        return collect($lines)->mapWithKeys(fn ($line) => [Markets::key($line) => [
            'line' => $line,
            'over' => 1 - $cdf[(int) floor($line)],
            'under' => $cdf[(int) floor($line)],
        ]]);
    }

    /** ¿Quién saca más? Probabilidad de que el local tenga más, igual o menos que el visitante */
    private function moreThan(float $home, float $away): array
    {
        $ph = self::pmf($home, 30);
        $pa = self::pmf($away, 30);
        $r = ['home' => 0.0, 'equal' => 0.0, 'away' => 0.0];

        foreach ($ph as $i => $a) {
            foreach ($pa as $j => $b) {
                $r[$i > $j ? 'home' : ($i === $j ? 'equal' : 'away')] += $a * $b;
            }
        }

        return $r;
    }

    /** Probabilidad de 0, 1, 2... eventos con una distribución de Poisson */
    private static function pmf(float $lambda, int $max): array
    {
        $out = [];
        $p = exp(-$lambda);
        for ($k = 0; $k <= $max; $k++) {
            if ($k > 0) {
                $p *= $lambda / $k;
            }
            $out[$k] = $p;
        }

        return $out;
    }

    /** P(X <= k) para k = 0..max */
    private function cdf(float $lambda, int $max): array
    {
        $acc = 0.0;
        $out = [];
        foreach (self::pmf($lambda, $max) as $k => $p) {
            $acc += $p;
            $out[$k] = min(1.0, $acc);
        }

        return $out;
    }
}
