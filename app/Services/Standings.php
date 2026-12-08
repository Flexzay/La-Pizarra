<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\League;
use App\Models\Team;
use Illuminate\Support\Collection;

/** Tabla de posiciones calculada con los partidos terminados de una liga */
class Standings
{
    public function forLeague(League $league): Collection
    {
        $all = Fixture::where('league_id', $league->id)->orderBy('kickoff_at')
            ->get(['home_team_id', 'away_team_id', 'home_goals', 'away_goals', 'status']);

        $empty = ['played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0, 'gf' => 0, 'ga' => 0, 'pts' => 0, 'form' => []];
        $rows = [];

        foreach ($all as $f) {
            $rows[$f->home_team_id] ??= $empty;
            $rows[$f->away_team_id] ??= $empty;

            if (! $f->isFinished()) {
                continue;
            }

            foreach ([[$f->home_team_id, $f->home_goals, $f->away_goals], [$f->away_team_id, $f->away_goals, $f->home_goals]] as [$id, $for, $against]) {
                $r = &$rows[$id];
                $r['played']++;
                $r['gf'] += $for;
                $r['ga'] += $against;
                $letter = $for <=> $against;
                $r['won'] += (int) ($letter === 1);
                $r['drawn'] += (int) ($letter === 0);
                $r['lost'] += (int) ($letter === -1);
                $r['pts'] += [1 => 3, 0 => 1, -1 => 0][$letter];
                $r['form'][] = [1 => 'G', 0 => 'E', -1 => 'P'][$letter];
                unset($r);
            }
        }

        $teams = Team::whereIn('id', array_keys($rows))->get()->keyBy('id');

        return collect($rows)
            ->map(fn ($r, $id) => array_merge($r, [
                'team' => $teams[$id],
                'gd' => $r['gf'] - $r['ga'],
                'form' => array_slice($r['form'], -5),
            ]))
            ->sortBy([['pts', 'desc'], ['gd', 'desc'], ['gf', 'desc']])
            ->values()
            ->map(fn ($r, $i) => $r + ['position' => $i + 1]);
    }
}
