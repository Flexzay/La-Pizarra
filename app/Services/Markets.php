<?php

namespace App\Services;

use App\Models\Prediction;

/**
 * Mercados como los de las casas de apuestas, calculados a partir de los
 * goles esperados (xG) de cada equipo con la distribución de Poisson.
 *
 * Las casas usan líneas con .5 (0.5, 1.5, 2.5...) para que no haya empate:
 *   "Más de 1.5 goles"  = 2 goles o más
 *   "Menos de 1.5 goles" = 0 o 1 gol
 */
class Markets
{
    public const TOTAL_LINES = [0.5, 1.5, 2.5, 3.5, 4.5];
    public const TEAM_LINES = [0.5, 1.5, 2.5];

    /** Probabilidad de cada marcador: $m[golesLocal][golesVisitante] */
    public static function scoreMatrix(float $lambdaHome, float $lambdaAway, int $maxGoals = 10): array
    {
        $ph = self::pmf($lambdaHome, $maxGoals);
        $pa = self::pmf($lambdaAway, $maxGoals);
        $matrix = [];
        $total = 0.0;

        foreach ($ph as $i => $pi) {
            foreach ($pa as $j => $pj) {
                $matrix[$i][$j] = $pi * $pj;
                $total += $pi * $pj;
            }
        }

        foreach ($matrix as $i => $row) {
            foreach ($row as $j => $p) {
                $matrix[$i][$j] = $p / $total;
            }
        }

        return $matrix;
    }

    public static function fromPrediction(Prediction $p): array
    {
        $m = self::scoreMatrix($p->home_xg, $p->away_xg);

        $sum = function (callable $condition) use ($m): float {
            $s = 0.0;
            foreach ($m as $i => $row) {
                foreach ($row as $j => $prob) {
                    if ($condition($i, $j)) {
                        $s += $prob;
                    }
                }
            }

            return $s;
        };

        $ou = fn (array $lines, callable $goals) => collect($lines)->mapWithKeys(function ($line) use ($sum, $goals) {
            $over = $sum(fn ($i, $j) => $goals($i, $j) > $line);

            return [self::key($line) => ['line' => $line, 'over' => $over, 'under' => 1 - $over]];
        })->all();

        $scores = [];
        foreach ($m as $i => $row) {
            foreach ($row as $j => $prob) {
                $scores[] = ['home' => $i, 'away' => $j, 'p' => $prob];
            }
        }
        usort($scores, fn ($a, $b) => $b['p'] <=> $a['p']);

        $btts = $sum(fn ($i, $j) => $i > 0 && $j > 0);

        return [
            '1x2' => ['1' => $p->home_win, 'X' => $p->draw, '2' => $p->away_win],
            'double' => [
                '1X' => $p->home_win + $p->draw,
                'X2' => $p->draw + $p->away_win,
                '12' => $p->home_win + $p->away_win,
            ],
            'total' => $ou(self::TOTAL_LINES, fn ($i, $j) => $i + $j),
            'home' => $ou(self::TEAM_LINES, fn ($i, $j) => $i),
            'away' => $ou(self::TEAM_LINES, fn ($i, $j) => $j),
            'btts' => ['yes' => $btts, 'no' => 1 - $btts],
            'scores' => array_slice($scores, 0, 6),
        ];
    }

    /** Clave de texto para una línea: 1.5 -> "1.5" (un float como clave de array se volvería 1) */
    public static function key(float $line): string
    {
        return number_format($line, 1, '.', '');
    }

    private static function pmf(float $lambda, int $maxGoals): array
    {
        $out = [];
        $p = exp(-$lambda);

        for ($k = 0; $k <= $maxGoals; $k++) {
            if ($k > 0) {
                $p *= $lambda / $k;
            }
            $out[$k] = $p;
        }

        return $out;
    }
}
