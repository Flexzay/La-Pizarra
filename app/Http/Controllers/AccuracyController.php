<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\League;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * "Aciertos": compara lo que el modelo dijo ANTES de cada partido
 * con lo que pasó de verdad, y lo explica en palabras simples.
 */
class AccuracyController extends Controller
{
    public function __invoke(Request $request)
    {
        $leagueId = $request->integer('liga') ?: null;

        $fixtures = Fixture::with(['prediction', 'homeTeam', 'awayTeam', 'league'])
            ->finished()
            ->has('prediction')
            ->when($leagueId, fn ($q) => $q->where('league_id', $leagueId))
            ->orderByDesc('kickoff_at')
            ->get();

        $total = $fixtures->count();
        $rate = fn (callable $hit) => $total ? $fixtures->filter($hit)->count() / $total : null;
        $goals = fn (Fixture $f) => $f->home_goals + $f->away_goals;
        $ou = fn (string $line) => $rate(fn (Fixture $f) => ($f->prediction->markets()['total'][$line]['over'] >= 0.5) === ($goals($f) > (float) $line));

        // Solo los pronósticos "seguros" (65% o más): ¿acierta más cuando está muy seguro?
        $confident = $fixtures->filter(fn (Fixture $f) => max($f->prediction->home_win, $f->prediction->draw, $f->prediction->away_win) >= 0.65);

        return view('accuracy', [
            'leagues' => League::orderBy('name')->get(),
            'leagueId' => $leagueId,
            'total' => $total,
            'winner' => $rate(fn (Fixture $f) => $f->prediction->pick() === $f->result()),
            'alwaysHome' => $rate(fn (Fixture $f) => $f->result() === 'H'),
            'confident' => [
                'count' => $confident->count(),
                'rate' => $confident->isEmpty() ? null : $confident->filter(fn (Fixture $f) => $f->prediction->pick() === $f->result())->count() / $confident->count(),
            ],
            'markets' => [
                ['Más/menos 1.5 goles', $ou('1.5'), '¿Habrá 2 goles o más?'],
                ['Más/menos 2.5 goles', $ou('2.5'), '¿Habrá 3 goles o más?'],
                ['Más/menos 3.5 goles', $ou('3.5'), '¿Habrá 4 goles o más?'],
                ['Ambos marcan', $rate(fn (Fixture $f) => ($f->prediction->btts >= 0.5) === ($f->home_goals > 0 && $f->away_goals > 0)), '¿Anotan los dos equipos?'],
            ],
            'recent' => $fixtures->take(25),
            'byMonth' => $this->byMonth($fixtures),
            'calibration' => $this->calibration($fixtures),
        ]);
    }

    /** Porcentaje de aciertos (ganador) mes a mes. Se omiten meses con menos de 10 partidos. */
    private function byMonth(Collection $fixtures): array
    {
        $months = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

        return $fixtures
            ->groupBy(fn (Fixture $f) => $f->localKickoff()->format('Y-m'))
            ->sortKeys()
            ->filter(fn (Collection $g) => $g->count() >= 10)
            ->map(function (Collection $g, string $ym) use ($months) {
                $hits = $g->filter(fn (Fixture $f) => $f->prediction->pick() === $f->result())->count();
                [$year, $month] = explode('-', $ym);
                $label = $months[(int) $month - 1];

                return [
                    'label' => $label . ' ' . substr($year, 2), // ej.: "ago 24"
                    'value' => $hits / $g->count(),
                    'tip' => ucfirst($label) . ' ' . $year . ': acertó ' . round($hits / $g->count() * 100) . "%\n" . $hits . ' de ' . $g->count() . ' partidos',
                ];
            })
            ->values()
            ->all();
    }

    /** Agrupa por la confianza del favorito y compara lo que dijo el modelo con lo que pasó. */
    private function calibration(Collection $fixtures): array
    {
        $bins = [[0, 0.45, '<45%'], [0.45, 0.55, '45–55%'], [0.55, 0.65, '55–65%'], [0.65, 0.75, '65–75%'], [0.75, 1.01, '75%+']];
        $fav = fn (Fixture $f) => max($f->prediction->home_win, $f->prediction->draw, $f->prediction->away_win);

        return collect($bins)
            ->map(function (array $bin) use ($fixtures, $fav) {
                [$from, $to, $label] = $bin;
                $group = $fixtures->filter(fn (Fixture $f) => $fav($f) >= $from && $fav($f) < $to);

                return $group->count() < 5 ? null : [
                    'label' => $label,
                    'said' => $group->avg($fav),
                    'real' => $group->filter(fn (Fixture $f) => $f->prediction->pick() === $f->result())->count() / $group->count(),
                    'count' => $group->count(),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
