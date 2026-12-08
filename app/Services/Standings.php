<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\League;
use App\Models\Standing;
use App\Models\Team;
use Illuminate\Support\Collection;

/**
 * Tablas de posiciones. Usa la tabla oficial descargada de API-Football (con sus fases y grupos);
 * si no se ha descargado, la calcula con los partidos terminados.
 */
class Standings
{
    /** Todas las tablas de la liga: ['Clausura' => filas, 'Cuadrangular A · Clausura' => filas, ...] */
    public function groups(League $league): Collection
    {
        $official = Standing::with('team')->where('league_id', $league->id)
            ->orderBy('group_order')->orderBy('rank')->get();

        if ($official->isEmpty()) {
            return collect(['Tabla' => $this->computed($league)]);
        }

        return $official->groupBy('group')
            ->mapWithKeys(fn (Collection $rows, string $group) => [$this->label($group, $league) => $rows->map(fn (Standing $s) => [
                'position' => $s->rank,
                'team' => $s->team,
                'played' => $s->played,
                'won' => $s->won,
                'drawn' => $s->drawn,
                'lost' => $s->lost,
                'gf' => $s->gf,
                'ga' => $s->ga,
                'gd' => $s->gf - $s->ga,
                'pts' => $s->points,
                // La API da la forma de la más nueva a la más vieja; la mostramos al revés
                'form' => array_reverse(str_split(strtr((string) $s->form, ['W' => 'G', 'D' => 'E', 'L' => 'P']))),
                'zone' => self::zone($s->description),
                'home' => $s->home,
                'away' => $s->away,
            ])->values()]);
    }

    /** La tabla principal: la primera fase grande (o la única) */
    public function forLeague(League $league): Collection
    {
        $groups = $this->groups($league);

        return $groups->first(fn (Collection $rows) => $rows->count() >= 10) ?? $groups->first();
    }

    /** Fila de un equipo en la tabla principal donde aparece */
    public function rowFor(League $league, int $teamId): ?array
    {
        return $this->groups($league)
            ->sortByDesc(fn (Collection $rows) => $rows->count())
            ->map(fn (Collection $rows) => $rows->firstWhere('team.id', $teamId))
            ->filter()
            ->first();
    }

    /** Nombre del grupo en español */
    private function label(string $group, League $league): string
    {
        if (str_contains($group, ' · Group ')) {
            [$stage, $g] = explode(' · Group ', $group);

            return "Cuadrangular {$g} · {$stage}";
        }

        $group = trim(last(explode(':', $group)));

        return match (true) {
            $group === 'UEFA Champions League' => 'Fase de liga',
            str_starts_with($group, 'Group ') => 'Grupo ' . substr($group, 6),
            $group === $league->name || in_array($group, ['LaLiga', 'Premier League', 'Serie A', 'Bundesliga', 'Ligue 1'], true) => 'Tabla',
            default => $group,
        };
    }

    /**
     * Zona de la tabla según la descripción de la API, en español y con su color.
     * Devuelve ['label' => 'Champions League', 'tone' => 'up'|'mid'|'down'|'final'] o null.
     */
    public static function zone(?string $description): ?array
    {
        if (! $description) {
            return null;
        }

        $d = strtolower($description);

        return match (true) {
            str_contains($d, 'relegation playoff'), str_contains($d, '(relegation)') => ['label' => 'Repechaje por el descenso', 'tone' => 'warn'],
            str_contains($d, 'relegation') => ['label' => 'Descenso', 'tone' => 'down'],
            str_contains($d, '1/8') => ['label' => 'Octavos de final', 'tone' => 'up'],
            str_contains($d, '1/16') => ['label' => 'Repechaje a octavos', 'tone' => 'mid'],
            str_contains($d, 'final') => ['label' => 'Clasifica a la final', 'tone' => 'up'],
            str_contains($d, 'next round') => ['label' => 'Clasifica a la siguiente fase', 'tone' => 'up'],
            str_contains($d, 'champions league qualification') => ['label' => 'Previa de Champions League', 'tone' => 'mid'],
            str_contains($d, 'champions league') => ['label' => 'Champions League', 'tone' => 'up'],
            str_contains($d, 'europa league') => ['label' => 'Europa League', 'tone' => 'mid'],
            str_contains($d, 'conference league') => ['label' => 'Conference League', 'tone' => 'low'],
            default => ['label' => $description, 'tone' => 'mid'],
        };
    }

    /** Tabla calculada con los partidos terminados (cuando no hay tabla oficial) */
    public function computed(League $league): Collection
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
