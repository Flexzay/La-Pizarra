<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\League;
use App\Services\CornersCards;
use App\Services\FixtureDetails;
use App\Services\MatchInsights;
use App\Services\TeamStats;
use App\Services\ValueBets;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class FixtureController extends Controller
{
    public function index(Request $request)
    {
        $tz = config('golstats.display_timezone');
        $leagueId = $request->integer('liga') ?: null;
        $live = $request->query('dia') === 'vivo';
        $date = $this->requestedDate($request, $tz);

        // Las fechas se guardan en UTC: convertimos el día local a UTC
        $start = $date->copy()->startOfDay()->utc();
        $end = $date->copy()->endOfDay()->utc();

        // "Mis equipos": solo partidos de los favoritos del usuario
        $mine = $request->boolean('mios') && $request->user() ? $request->user()->favoriteTeamIds() : null;

        $base = Fixture::query()
            ->when($leagueId, fn ($q) => $q->where('league_id', $leagueId))
            ->when($mine !== null, fn ($q) => $q->where(fn ($q) => $q->whereIn('home_team_id', $mine)->orWhereIn('away_team_id', $mine)));

        $fixtures = (clone $base)
            ->with(['league', 'homeTeam', 'awayTeam', 'prediction'])
            ->when($live, fn ($q) => $q->live(), fn ($q) => $q->whereBetween('kickoff_at', [$start, $end]))
            ->orderBy('kickoff_at')
            ->get();

        // Día anterior y siguiente que tengan partidos (para navegar rápido)
        $prev = (clone $base)->where('kickoff_at', '<', $start)->max('kickoff_at');
        $next = (clone $base)->where('kickoff_at', '>', $end)->min('kickoff_at');

        return view('fixtures.index', [
            'live' => $live,
            'date' => $date,
            'isToday' => $date->isSameDay(now($tz)),
            'leagueId' => $leagueId,
            'mine' => $mine !== null,
            'leagues' => League::orderBy('name')->get(),
            'groups' => $fixtures->groupBy('league_id'),
            'prevDate' => $prev ? Carbon::parse($prev, 'UTC')->timezone($tz)->toDateString() : null,
            'nextDate' => $next ? Carbon::parse($next, 'UTC')->timezone($tz)->toDateString() : null,
        ]);
    }

    public function show(Request $request, Fixture $fixture, TeamStats $stats, FixtureDetails $details, CornersCards $cornersCards, ValueBets $value)
    {
        // Si el partido ya empezó y no tenemos goleadores ni alineaciones, se descargan ahora (1 petición)
        $details->ensure($fixture);

        $fixture->load(['league', 'homeTeam', 'awayTeam', 'prediction', 'stats']);
        $before = $fixture->kickoff_at;

        $hasLineups = isset($fixture->lineups['home']['xi'], $fixture->lineups['away']['xi']);
        $setPieces = $cornersCards->for($fixture);

        $tabs = array_filter([
            'resumen' => ['Resumen', 'target'],
            'partido' => ! empty($fixture->events) ? ['Incidencias', 'list'] : null,
            'alineaciones' => $hasLineups ? ['Alineaciones', 'shirt'] : null,
            'goles' => ['Pronóstico de goles', 'ball'],
            'corners' => $setPieces ? ['Corners y tarjetas', 'flag'] : null,
            'equipos' => ['Equipos', 'users'],
            'historial' => ['Historial', 'clock'],
        ]);
        $tab = array_key_exists($request->query('tab'), $tabs) ? $request->query('tab') : 'resumen';

        return view('fixtures.show', [
            'f' => $fixture,
            'tabs' => $tabs,
            'tab' => $tab,
            'insights' => MatchInsights::for($fixture),
            'setPieces' => $setPieces,
            'valueMarkets' => $value->markets($fixture),
            'odds' => $value->compare($fixture),
            'homeForm' => $stats->form($fixture->home_team_id, $before),
            'awayForm' => $stats->form($fixture->away_team_id, $before),
            'homeAvg' => $stats->averages($fixture->home_team_id, $before),
            'awayAvg' => $stats->averages($fixture->away_team_id, $before),
            // El local jugando en casa vs el visitante jugando fuera (últimos 10 de cada uno)
            'homeSplit' => $stats->split($fixture->home_team_id, $before, 'home'),
            'awaySplit' => $stats->split($fixture->away_team_id, $before, 'away'),
            'h2h' => $stats->headToHead($fixture->home_team_id, $fixture->away_team_id, $before),
        ]);
    }

    /** Fecha pedida: ?fecha=2025-05-25, o atajos ?dia=ayer|manana. Por defecto, hoy. */
    private function requestedDate(Request $request, string $tz): Carbon
    {
        if ($request->filled('fecha')) {
            try {
                return Carbon::createFromFormat('Y-m-d', $request->query('fecha'), $tz)->startOfDay();
            } catch (\Throwable) {
                // fecha inválida: seguimos con hoy
            }
        }

        return match ($request->query('dia')) {
            'ayer' => now($tz)->subDay(),
            'manana' => now($tz)->addDay(),
            default => now($tz),
        };
    }
}
