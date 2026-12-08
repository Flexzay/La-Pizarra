<?php

namespace App\Services;

use App\Models\Fixture;

/**
 * Modelo de Poisson para fútbol.
 *
 * 1. Calcula el promedio de goles de local y de visitante en la liga.
 * 2. Mide la fuerza de ataque y defensa de cada equipo comparada con ese promedio.
 * 3. Estima los goles esperados (xG) de cada equipo en este partido.
 * 4. Con la distribución de Poisson saca la probabilidad de cada marcador
 *    (0-0, 1-0, 2-1...) y de ahí: 1X2, más de 2.5 goles, ambos marcan, etc.
 *
 * Solo usa partidos jugados ANTES del partido a pronosticar, así no "hace trampa".
 */
class PoissonPredictor
{
    public const MODEL = 'poisson-v1';

    public function __construct(
        private int $lookback = 20,
        private float $shrink = 5.0,
        private int $maxGoals = 10,
        private int $minLeagueMatches = 10,
    ) {}

    public static function fromConfig(): self
    {
        $c = config('golstats.model');

        return new self($c['lookback'], (float) $c['shrink'], $c['max_goals'], $c['min_league_matches']);
    }

    public function predict(Fixture $fixture): ?array
    {
        $history = Fixture::query()
            ->where('league_id', $fixture->league_id)
            ->finished()
            ->where('kickoff_at', '<', $fixture->kickoff_at)
            ->orderByDesc('kickoff_at')
            ->get(['home_team_id', 'away_team_id', 'home_goals', 'away_goals', 'kickoff_at']);

        if ($history->count() < $this->minLeagueMatches) {
            return null; // muy pocos datos para pronosticar
        }

        $avgHome = max(0.2, (float) $history->avg('home_goals'));
        $avgAway = max(0.2, (float) $history->avg('away_goals'));

        // Partidos del local jugando en casa y del visitante jugando fuera
        $homeGames = $history->where('home_team_id', $fixture->home_team_id)->take($this->lookback);
        $awayGames = $history->where('away_team_id', $fixture->away_team_id)->take($this->lookback);

        $homeAttack = $this->strength($homeGames->sum('home_goals'), $homeGames->count(), $avgHome);
        $homeDefense = $this->strength($homeGames->sum('away_goals'), $homeGames->count(), $avgAway);
        $awayAttack = $this->strength($awayGames->sum('away_goals'), $awayGames->count(), $avgAway);
        $awayDefense = $this->strength($awayGames->sum('home_goals'), $awayGames->count(), $avgHome);

        $lambdaHome = $homeAttack * $awayDefense * $avgHome;
        $lambdaAway = $awayAttack * $homeDefense * $avgAway;

        return $this->fromExpectedGoals($lambdaHome, $lambdaAway) + [
            'sample_size' => min($homeGames->count(), $awayGames->count()),
            'model' => self::MODEL,
        ];
    }

    /**
     * Fuerza relativa (1.0 = promedio de la liga). Con pocos partidos se
     * "encoge" hacia 1.0 para que una racha corta no dispare los números.
     */
    private function strength(float $goals, int $games, float $leagueAvg): float
    {
        return (($goals + $this->shrink * $leagueAvg) / ($games + $this->shrink)) / $leagueAvg;
    }

    public function fromExpectedGoals(float $lambdaHome, float $lambdaAway): array
    {
        $ph = $this->pmf($lambdaHome);
        $pa = $this->pmf($lambdaAway);

        $home = $draw = $away = $over = $btts = $total = 0.0;
        $best = [0, 0, 0.0];

        foreach ($ph as $i => $pi) {
            foreach ($pa as $j => $pj) {
                $p = $pi * $pj;
                $total += $p;

                if ($i > $j) {
                    $home += $p;
                } elseif ($i === $j) {
                    $draw += $p;
                } else {
                    $away += $p;
                }

                if ($i + $j >= 3) {
                    $over += $p;
                }
                if ($i > 0 && $j > 0) {
                    $btts += $p;
                }
                if ($p > $best[2]) {
                    $best = [$i, $j, $p];
                }
            }
        }

        return [
            'home_win' => round($home / $total, 4),
            'draw' => round($draw / $total, 4),
            'away_win' => round($away / $total, 4),
            'home_xg' => round($lambdaHome, 2),
            'away_xg' => round($lambdaAway, 2),
            'over_2_5' => round($over / $total, 4),
            'btts' => round($btts / $total, 4),
            'likely_home' => $best[0],
            'likely_away' => $best[1],
            'likely_prob' => round($best[2] / $total, 4),
        ];
    }

    /** Probabilidad de marcar 0, 1, 2... goles (distribución de Poisson) */
    private function pmf(float $lambda): array
    {
        $out = [];
        $p = exp(-$lambda);

        for ($k = 0; $k <= $this->maxGoals; $k++) {
            if ($k > 0) {
                $p *= $lambda / $k;
            }
            $out[$k] = $p;
        }

        return $out;
    }
}
