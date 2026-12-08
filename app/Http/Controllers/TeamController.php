<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\League;
use App\Models\Team;
use App\Services\Standings;
use App\Services\TeamStats;

class TeamController extends Controller
{
    public function show(Team $team, TeamStats $stats, Standings $standings)
    {
        $played = fn ($q) => $q->where('home_team_id', $team->id)->orWhere('away_team_id', $team->id);

        $finished = Fixture::with(['homeTeam', 'awayTeam', 'league'])->where($played)->finished()
            ->orderByDesc('kickoff_at')->get();

        $last20 = $finished->take(20);
        $n = max(1, $last20->count());

        // Liga principal del equipo: donde más partidos juega (no la Champions, que es más corta)
        $mainLeagueId = $finished->countBy('league_id')->sortDesc()->keys()->first();
        $league = $finished->firstWhere('league_id', $mainLeagueId)?->league
            ?? League::find(Fixture::where($played)->value('league_id'));
        $row = $league ? $standings->rowFor($league, $team->id) : null;

        return view('teams.show', [
            'team' => $team,
            'league' => $league,
            'row' => $row,
            'form' => $stats->form($team->id, now(), 10),
            'avg' => $stats->averages($team->id, now(), 20),
            'recent' => $finished->take(10),
            'upcoming' => Fixture::with(['homeTeam', 'awayTeam'])->where($played)
                ->whereNotIn('status', Fixture::FINISHED)->where('kickoff_at', '>=', now()->subHours(3))
                ->orderBy('kickoff_at')->limit(5)->get(),
            'overRates' => collect([0.5, 1.5, 2.5, 3.5, 4.5])->mapWithKeys(fn ($l) => [
                number_format($l, 1) => $last20->filter(fn ($f) => $f->home_goals + $f->away_goals > $l)->count() / $n,
            ]),
            'sample' => $last20->count(),
            'split' => [
                'home' => $stats->split($team->id, now(), 'home', 19),
                'away' => $stats->split($team->id, now(), 'away', 19),
            ],
            'goalsChart' => $finished->take(15)->reverse()->values()->map(fn (Fixture $f) => [
                'for' => $f->goalsFor($team->id),
                'against' => $f->goalsAgainst($team->id),
                'label' => $f->letterFor($team->id),
                'tip' => $f->localKickoff()->format('d/m/Y') . ' · ' . $f->league->name . "\n"
                    . $f->homeTeam->name . ' ' . $f->home_goals . ' – ' . $f->away_goals . ' ' . $f->awayTeam->name,
            ])->all(),
        ]);
    }
}
