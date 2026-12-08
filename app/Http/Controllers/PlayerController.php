<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\League;
use App\Models\Player;
use App\Services\ApiFootball;
use App\Services\FootballImport;
use Illuminate\Support\Facades\Log;
use Throwable;

class PlayerController extends Controller
{
    /** /jugador/{id de API-Football}: si no tenemos su ficha completa, se descarga (1 petición) */
    public function show(int $apiId, FootballImport $import, ApiFootball $api)
    {
        $player = Player::where('api_id', $apiId)->first();

        if (! $player?->synced_at && $api->enabled() && $api->usedToday() < config('golstats.api_football.details_budget')) {
            try {
                $player = $import->player($apiId, (int) League::max('season')) ?? $player;
            } catch (Throwable $e) {
                Log::warning("No se pudo descargar el jugador {$apiId}: {$e->getMessage()}");
            }
        }

        abort_unless($player, 404);

        $stats = $player->stats()->with(['league', 'team'])->orderByDesc('minutes')->get();
        $minutes = max(1, $stats->sum('minutes'));
        $rated = $stats->whereNotNull('rating');

        // Sus partidos con alineación descargada: calificación y goles de cada uno
        $matches = Fixture::with(['homeTeam', 'awayTeam', 'league'])
            ->whereNotNull('lineups')
            ->where(fn ($q) => $q->whereIn('home_team_id', $stats->pluck('team_id'))->orWhereIn('away_team_id', $stats->pluck('team_id')))
            ->orderByDesc('kickoff_at')
            ->get()
            ->map(function (Fixture $f) use ($apiId) {
                foreach (['home', 'away'] as $side) {
                    foreach (['xi', 'subs'] as $part) {
                        foreach ($f->lineups[$side][$part] ?? [] as $p) {
                            if ($p['id'] === $apiId) {
                                $events = collect($f->events)->where('player_id', $apiId);
                                $cameIn = collect($f->events)->where('type', 'sub')->firstWhere('assist_id', $apiId);

                                return ($part === 'xi' || $cameIn) ? [
                                    'fixture' => $f,
                                    'starter' => $part === 'xi',
                                    'rating' => $p['rating'],
                                    'goals' => $events->whereIn('type', ['goal', 'penalty'])->count(),
                                    'assists' => collect($f->events)->whereIn('type', ['goal', 'penalty'])->where('assist_id', $apiId)->count(),
                                    'card' => $events->whereIn('type', ['yellow', 'red', 'second_yellow'])->last()['type'] ?? null,
                                ] : null;
                            }
                        }
                    }
                }

                return null;
            })
            ->filter()
            ->take(10)
            ->values();

        return view('players.show', [
            'player' => $player,
            'stats' => $stats,
            'team' => $stats->first()?->team,
            'totals' => [
                'appearances' => $stats->sum('appearances'),
                'minutes' => $stats->sum('minutes'),
                'goals' => $stats->sum('goals'),
                'assists' => $stats->sum('assists'),
                'yellow' => $stats->sum('yellow'),
                'red' => $stats->sum('red'),
                // Promedio ponderado por minutos jugados
                'rating' => $rated->isEmpty() ? null : $rated->sum(fn ($s) => $s->rating * $s->minutes) / max(1, $rated->sum('minutes')),
                'per90' => ($stats->sum('goals') + $stats->sum('assists')) / $minutes * 90,
            ],
            'matches' => $matches,
        ]);
    }
}
