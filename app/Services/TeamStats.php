<?php

namespace App\Services;

use App\Models\Fixture;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;

/** Estadísticas de un equipo calculadas con sus partidos anteriores */
class TeamStats
{
    /** Últimos resultados: [['letter' => 'G'|'E'|'P', 'fixture' => Fixture], ...] */
    public function form(int $teamId, Carbon $before, int $n = 5): Collection
    {
        return $this->lastGames($teamId, $before, $n)
            ->map(fn (Fixture $f) => ['letter' => $f->letterFor($teamId), 'fixture' => $f]);
    }

    /** Promedios por partido de los últimos N partidos */
    public function averages(int $teamId, Carbon $before, int $n = 10): ?array
    {
        $games = $this->lastGames($teamId, $before, $n, withStats: true);

        if ($games->isEmpty()) {
            return null;
        }

        $own = $games->map(fn (Fixture $f) => $f->stats->firstWhere('team_id', $teamId))->filter();

        return [
            'games' => $games->count(),
            'goals_for' => $games->avg(fn (Fixture $f) => $f->goalsFor($teamId)),
            'goals_against' => $games->avg(fn (Fixture $f) => $f->goalsAgainst($teamId)),
            'over_2_5' => $games->filter(fn (Fixture $f) => $f->home_goals + $f->away_goals >= 3)->count() / $games->count(),
            'btts' => $games->filter(fn (Fixture $f) => $f->home_goals > 0 && $f->away_goals > 0)->count() / $games->count(),
            'shots' => $own->isEmpty() ? null : $own->avg('shots'),
            'corners' => $own->isEmpty() ? null : $own->avg('corners'),
            'cards' => $own->isEmpty() ? null : $own->avg(fn ($s) => (int) $s->yellow_cards + (int) $s->red_cards),
        ];
    }

    /**
     * Rendimiento solo de local ('home') o solo de visitante ('away') en los últimos N partidos de ese tipo.
     * Incluye corners y tarjetas cuando hay estadísticas descargadas.
     */
    public function split(int $teamId, Carbon $before, string $side, int $n = 10): ?array
    {
        $games = Fixture::with('stats')
            ->finished()
            ->where('kickoff_at', '<', $before)
            ->where($side === 'home' ? 'home_team_id' : 'away_team_id', $teamId)
            ->orderByDesc('kickoff_at')
            ->limit($n)
            ->get();

        if ($games->isEmpty()) {
            return null;
        }

        $count = $games->count();
        $letters = $games->map(fn (Fixture $f) => $f->letterFor($teamId));
        $own = $games->map(fn (Fixture $f) => $f->stats->firstWhere('team_id', $teamId))->filter();

        return [
            'games' => $count,
            'won' => $letters->filter(fn ($l) => $l === 'G')->count(),
            'drawn' => $letters->filter(fn ($l) => $l === 'E')->count(),
            'lost' => $letters->filter(fn ($l) => $l === 'P')->count(),
            'ppg' => ($letters->filter(fn ($l) => $l === 'G')->count() * 3 + $letters->filter(fn ($l) => $l === 'E')->count()) / $count,
            'goals_for' => $games->avg(fn (Fixture $f) => $f->goalsFor($teamId)),
            'goals_against' => $games->avg(fn (Fixture $f) => $f->goalsAgainst($teamId)),
            'over_2_5' => $games->filter(fn (Fixture $f) => $f->home_goals + $f->away_goals >= 3)->count() / $count,
            'btts' => $games->filter(fn (Fixture $f) => $f->home_goals > 0 && $f->away_goals > 0)->count() / $count,
            'clean_sheets' => $games->filter(fn (Fixture $f) => $f->goalsAgainst($teamId) === 0)->count() / $count,
            'corners' => $own->isEmpty() ? null : $own->avg('corners'),
        ];
    }

    /** Últimos enfrentamientos directos entre dos equipos */
    public function headToHead(int $teamA, int $teamB, Carbon $before, int $n = 5): Collection
    {
        return Fixture::with(['homeTeam', 'awayTeam'])
            ->finished()
            ->where('kickoff_at', '<', $before)
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('home_team_id', $teamA)->where('away_team_id', $teamB))
                ->orWhere(fn ($q) => $q->where('home_team_id', $teamB)->where('away_team_id', $teamA)))
            ->orderByDesc('kickoff_at')
            ->limit($n)
            ->get();
    }

    private function lastGames(int $teamId, Carbon $before, int $n, bool $withStats = false): Collection
    {
        return Fixture::with($withStats ? ['stats'] : ['homeTeam', 'awayTeam'])
            ->finished()
            ->where('kickoff_at', '<', $before)
            ->where(fn ($q) => $q->where('home_team_id', $teamId)->orWhere('away_team_id', $teamId))
            ->orderByDesc('kickoff_at')
            ->limit($n)
            ->get();
    }
}
