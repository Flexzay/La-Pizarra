<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\Team;
use App\Services\TeamStats;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request, TeamStats $stats)
    {
        $teams = $request->user()->favoriteTeams()->orderBy('name')->get();
        $ids = $teams->pluck('id');

        $theirs = fn () => Fixture::with(['league', 'homeTeam', 'awayTeam', 'prediction'])
            ->where(fn ($q) => $q->whereIn('home_team_id', $ids)->orWhereIn('away_team_id', $ids));

        return view('favorites.index', [
            'teams' => $teams->map(fn (Team $t) => ['team' => $t, 'form' => $stats->form($t->id, now(), 5)]),
            'upcoming' => $theirs()->whereNotIn('status', Fixture::FINISHED)
                ->where('kickoff_at', '>=', now()->subHours(3))->orderBy('kickoff_at')->limit(9)->get(),
            'recent' => $theirs()->finished()->orderByDesc('kickoff_at')->limit(9)->get(),
        ]);
    }

    /** Agrega o quita un equipo de favoritos */
    public function toggle(Request $request, Team $team)
    {
        $result = $request->user()->favoriteTeams()->toggle($team->id);
        $added = ! empty($result['attached']);

        return back()->with('status', $added ? "Ahora sigues a {$team->name}." : "Dejaste de seguir a {$team->name}.");
    }
}
