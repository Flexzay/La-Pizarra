<?php

namespace App\Services;

use App\Models\Fixture;

/**
 * Traduce los números del modelo a frases simples y "picks" claros,
 * para que cualquiera entienda el pronóstico de un vistazo.
 * Si el partido ya terminó, cada pick dice si se acertó o no.
 */
class MatchInsights
{
    public static function for(Fixture $f): ?array
    {
        $p = $f->prediction;
        if (! $p) {
            return null;
        }

        $mk = $p->markets();
        $home = $f->homeTeam->name;
        $away = $f->awayTeam->name;
        $done = $f->isFinished();
        $goals = $done ? $f->home_goals + $f->away_goals : null;
        $result = $f->result();
        $max = max($p->home_win, $p->draw, $p->away_win);

        $picks = [];

        // 1. Resultado
        if ($max >= 0.5 && $p->draw !== $max) {
            $isHome = $p->home_win === $max;
            $picks[] = self::pick('Resultado', 'Gana ' . ($isHome ? $home : $away), $max,
                'El modelo lo ve como favorito claro.',
                $done ? $result === ($isHome ? 'H' : 'A') : null);
        } else {
            $isHome = $p->home_win >= $p->away_win;
            $key = $isHome ? '1X' : 'X2';
            $picks[] = self::pick('Resultado', ($isHome ? $home : $away) . ' o empate', $mk['double'][$key],
                "Partido parejo: lo más seguro es la doble oportunidad ({$key}), que gana si " . ($isHome ? $home : $away) . ' no pierde.',
                $done ? $result !== ($isHome ? 'A' : 'H') : null);
        }

        // 2. Goles (línea principal 2.5)
        $o25 = $mk['total']['2.5'];
        $over = $o25['over'] >= 0.5;
        $picks[] = self::pick('Goles', $over ? 'Más de 2.5 goles' : 'Menos de 2.5 goles', $over ? $o25['over'] : $o25['under'],
            $over ? 'Se gana si hay 3 goles o más en total.' : 'Se gana si hay 2 goles o menos en total.',
            $done ? ($goals > 2.5) === $over : null);

        // 3. Goles, la opción más segura
        $o15 = $mk['total']['1.5']['over'];
        $u35 = $mk['total']['3.5']['under'];
        $picks[] = $o15 >= $u35
            ? self::pick('Goles (más seguro)', 'Más de 1.5 goles', $o15, 'Se gana si hay 2 goles o más.', $done ? $goals > 1.5 : null)
            : self::pick('Goles (más seguro)', 'Menos de 3.5 goles', $u35, 'Se gana si hay 3 goles o menos.', $done ? $goals < 3.5 : null);

        // 4. Ambos marcan
        $yes = $mk['btts']['yes'] >= 0.5;
        $picks[] = self::pick('Ambos marcan', $yes ? 'Sí' : 'No', $yes ? $mk['btts']['yes'] : $mk['btts']['no'],
            $yes ? 'Los dos equipos anotan al menos un gol.' : 'Al menos uno de los dos se queda sin marcar.',
            $done ? (($f->home_goals > 0 && $f->away_goals > 0) === $yes) : null);

        // 5. Marcador exacto
        $s = $mk['scores'][0];
        $picks[] = self::pick('Marcador exacto', "{$s['home']} – {$s['away']}", $s['p'],
            'Es el más probable, pero acertar el marcador exacto es difícil.',
            $done ? ($f->home_goals === $s['home'] && $f->away_goals === $s['away']) : null);

        $headline = match (true) {
            $max < 0.45 => 'Partido parejo',
            $p->home_win === $max => "{$home} es favorito",
            $p->away_win === $max => "{$away} es favorito",
            default => 'El empate es lo más probable',
        };

        return [
            'headline' => $headline,
            'sentence' => sprintf(
                'Se esperan unos %s goles en total: %s de %s y %s de %s.',
                number_format($p->home_xg + $p->away_xg, 1), number_format($p->home_xg, 1), $home, number_format($p->away_xg, 1), $away
            ),
            'picks' => $picks,
        ];
    }

    private static function pick(string $title, string $pick, float $p, string $note, ?bool $hit): array
    {
        return compact('title', 'pick', 'p', 'note', 'hit');
    }
}
