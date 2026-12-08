<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\League;
use App\Services\Standings;

class LeagueController extends Controller
{
    public function index()
    {
        $leagues = League::orderBy('country')->orderBy('name')->get()->map(function (League $league) {
            $finished = Fixture::where('league_id', $league->id)->finished();

            return [
                'league' => $league,
                'matches' => Fixture::where('league_id', $league->id)->count(),
                'played' => (clone $finished)->count(),
                'avgGoals' => (clone $finished)->selectRaw('AVG(home_goals + away_goals) as g')->value('g'),
                'leader' => app(Standings::class)->forLeague($league)->first(),
            ];
        });

        return view('leagues.index', ['items' => $leagues]);
    }

    public function show(League $league, Standings $standings)
    {
        $finished = Fixture::with(['homeTeam', 'awayTeam'])->where('league_id', $league->id)->finished();
        $all = (clone $finished)->get(['home_goals', 'away_goals']);
        $n = max(1, $all->count());

        return view('leagues.show', [
            'league' => $league,
            'table' => $standings->forLeague($league),
            'recent' => (clone $finished)->orderByDesc('kickoff_at')->limit(10)->get(),
            'upcoming' => Fixture::with(['homeTeam', 'awayTeam'])->where('league_id', $league->id)
                ->whereNotIn('status', Fixture::FINISHED)->where('kickoff_at', '>=', now()->subHours(3))
                ->orderBy('kickoff_at')->limit(10)->get(),
            'summary' => $all->isEmpty() ? null : [
                'played' => $all->count(),
                'goals' => $all->avg(fn ($f) => $f->home_goals + $f->away_goals),
                'home' => $all->filter(fn ($f) => $f->home_goals > $f->away_goals)->count() / $n,
                'draw' => $all->filter(fn ($f) => $f->home_goals === $f->away_goals)->count() / $n,
                'away' => $all->filter(fn ($f) => $f->home_goals < $f->away_goals)->count() / $n,
                'over' => collect([0.5, 1.5, 2.5, 3.5])->mapWithKeys(fn ($l) => [
                    number_format($l, 1) => $all->filter(fn ($f) => $f->home_goals + $f->away_goals > $l)->count() / $n,
                ]),
                'btts' => $all->filter(fn ($f) => $f->home_goals > 0 && $f->away_goals > 0)->count() / $n,
            ],
        ]);
    }
}
