<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\League;
use App\Models\PlayerStat;
use App\Services\Standings;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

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

    public function show(Request $request, League $league, Standings $standings)
    {
        $finished = Fixture::with(['homeTeam', 'awayTeam'])->where('league_id', $league->id)->finished();
        $all = (clone $finished)->get(['home_goals', 'away_goals']);
        $n = max(1, $all->count());

        // Fases o grupos de la tabla (Apertura, Clausura, cuadrangulares...). ?fase=clausura
        $byLabel = $standings->groups($league);
        $groups = $byLabel->mapWithKeys(fn ($rows, $label) => [Str::slug($label) => $rows]);
        $labels = $byLabel->keys()->mapWithKeys(fn ($label) => [Str::slug($label) => $label]);
        $main = $groups->search(fn (Collection $rows) => $rows->count() >= 10) ?: $groups->keys()->first();
        $phase = $groups->has($request->query('fase')) ? $request->query('fase') : $main;

        $top = fn (string $column) => PlayerStat::with(['player', 'team'])
            ->where('league_id', $league->id)->where($column, '>', 0)
            ->orderByDesc($column)->orderBy('minutes')->limit(10)->get();

        return view('leagues.show', [
            'league' => $league,
            'table' => $groups[$phase],
            'phases' => $labels->map(fn ($label, $slug) => [$label, $slug === $main ? 'trophy' : 'list'])->all(),
            'phase' => $phase,
            'scorers' => $top('goals'),
            'assisters' => $top('assists'),
            'homeAway' => $this->homeAway($groups[$main] ?? collect()),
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

    /** Los 5 mejores de local y de visitante, por puntos por partido (solo con tabla oficial) */
    private function homeAway(Collection $rows): ?array
    {
        if ($rows->isEmpty() || ! isset($rows->first()['home'])) {
            return null;
        }

        $best = fn (string $side) => $rows
            ->filter(fn ($r) => ($r[$side]['played'] ?? 0) > 0)
            ->map(fn ($r) => [
                'team' => $r['team'],
                'played' => $r[$side]['played'],
                'won' => $r[$side]['won'],
                'drawn' => $r[$side]['drawn'],
                'lost' => $r[$side]['lost'],
                'ppg' => ($r[$side]['won'] * 3 + $r[$side]['drawn']) / $r[$side]['played'],
            ])
            ->sortByDesc('ppg')->take(5)->values();

        return ['home' => $best('home'), 'away' => $best('away')];
    }
}
