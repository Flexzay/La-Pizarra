<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\FixtureStat;
use App\Models\Team;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Descarga y guarda el detalle de un partido: incidencias (goles, tarjetas, cambios),
 * alineaciones con calificación de cada jugador, estadísticas y marcador al descanso.
 * Todo sale de UNA petición a API-Football: /fixtures?id=X
 */
class FixtureDetails
{
    public function __construct(private ApiFootball $api) {}

    /**
     * Se usa al abrir un partido: si aún no tiene detalle, lo descarga (1 petición).
     * Respeta un presupuesto diario para no gastar todas las peticiones del plan gratis.
     */
    public function ensure(Fixture $fixture): void
    {
        $stale = $fixture->details_synced_at === null
            || ($fixture->isLive() && $fixture->details_synced_at->lt(now()->subMinutes(2)));

        $started = $fixture->isFinished() || $fixture->isLive()
            || $fixture->kickoff_at->lt(now()->addHour()); // las alineaciones salen ~1 h antes

        if (! $stale || ! $started || ! $fixture->api_id || ! $this->api->enabled()
            || $this->api->usedToday() >= config('golstats.api_football.details_budget')) {
            return;
        }

        try {
            $this->sync($fixture);
        } catch (Throwable $e) {
            Log::warning("No se pudo descargar el detalle del partido {$fixture->id}: {$e->getMessage()}");
        }
    }

    public function sync(Fixture $fixture): void
    {
        $item = $this->api->get('/fixtures', ['id' => $fixture->api_id])[0] ?? null;

        if (! $item) {
            return;
        }

        $fixture->loadMissing(['homeTeam', 'awayTeam']);
        $sides = [$fixture->homeTeam->api_id => 'home', $fixture->awayTeam->api_id => 'away'];

        $lineups = $this->lineups($item, $sides);

        $fixture->update([
            'status' => $item['fixture']['status']['short'],
            'minute' => $item['fixture']['status']['elapsed'],
            'home_goals' => $item['goals']['home'],
            'away_goals' => $item['goals']['away'],
            'ht_home_goals' => $item['score']['halftime']['home'] ?? null,
            'ht_away_goals' => $item['score']['halftime']['away'] ?? null,
            'events' => $this->events($item, $sides, $lineups),
            'lineups' => $lineups ?: null,
            'details_synced_at' => now(),
        ]);

        $this->stats($fixture, $item['statistics'] ?? []);
    }

    /** Alineación de cada lado: formación, entrenador, colores, titulares y suplentes con su calificación */
    private function lineups(array $item, array $sides): array
    {
        $ratings = collect($item['players'] ?? [])
            ->flatMap(fn ($team) => $team['players'])
            ->mapWithKeys(fn ($p) => [$p['player']['id'] => [
                'rating' => $p['statistics'][0]['games']['rating'] ?? null,
                'captain' => $p['statistics'][0]['games']['captain'] ?? false,
            ]]);

        $player = fn (array $p) => [
            'id' => $p['player']['id'],
            'name' => $p['player']['name'],
            'number' => $p['player']['number'],
            'pos' => $p['player']['pos'],
            'grid' => $p['player']['grid'],
            'rating' => isset($ratings[$p['player']['id']]['rating']) ? (float) $ratings[$p['player']['id']]['rating'] : null,
            'captain' => (bool) ($ratings[$p['player']['id']]['captain'] ?? false),
        ];

        $color = fn (?array $c) => $c ? ['bg' => '#' . $c['primary'], 'fg' => '#' . $c['number']] : null;

        $out = [];
        foreach ($item['lineups'] ?? [] as $l) {
            if (! $side = $sides[$l['team']['id']] ?? null) {
                continue;
            }

            $out[$side] = [
                'formation' => $l['formation'],
                'coach' => $l['coach']['name'] ?? null,
                'colors' => [
                    'player' => $color($l['team']['colors']['player'] ?? null),
                    'goalkeeper' => $color($l['team']['colors']['goalkeeper'] ?? null),
                ],
                'xi' => array_map($player, $l['startXI'] ?? []),
                'subs' => array_map($player, $l['substitutes'] ?? []),
            ];
        }

        return $out;
    }

    /** Incidencias normalizadas, en orden de minuto y con el marcador parcial en cada gol */
    private function events(array $item, array $sides, array $lineups): array
    {
        // ¿De qué equipo es cada jugador? (para los autogoles)
        $playerSide = [];
        foreach ($lineups as $side => $l) {
            foreach ([...$l['xi'], ...$l['subs']] as $p) {
                $playerSide[$p['id']] = $side;
            }
        }

        $score = ['home' => 0, 'away' => 0];
        $events = [];

        foreach ($item['events'] ?? [] as $e) {
            $detail = (string) $e['detail'];
            $type = match (strtolower($e['type'])) {
                'goal' => match (true) {
                    str_contains($detail, 'Own') => 'own_goal',
                    str_contains($detail, 'Missed') => 'missed_penalty',
                    str_contains($detail, 'Penalty') => 'penalty',
                    default => 'goal',
                },
                'card' => match (true) {
                    str_contains($detail, 'Second') => 'second_yellow',
                    str_contains($detail, 'Red') => 'red',
                    default => 'yellow',
                },
                'subst' => 'sub',
                'var' => 'var',
                default => null,
            };

            $side = $playerSide[$e['player']['id'] ?? 0] ?? $sides[$e['team']['id']] ?? null;
            if (! $type || ! $side) {
                continue;
            }

            $event = [
                'minute' => (int) $e['time']['elapsed'],
                'extra' => $e['time']['extra'],
                'side' => $side,
                'type' => $type,
                'player' => $e['player']['name'],
                'player_id' => $e['player']['id'],
                'assist' => $e['assist']['name'],
                'assist_id' => $e['assist']['id'],
                'detail' => $detail,
            ];

            // Los goles de la tanda de penales (minuto 120+) no suman al marcador
            if (in_array($type, ['goal', 'penalty', 'own_goal'], true) && strtolower($e['comments'] ?? '') !== 'penalty shootout') {
                $scorer = $type === 'own_goal' ? ($side === 'home' ? 'away' : 'home') : $side;
                $score[$scorer]++;
                $event['score'] = $score['home'] . '-' . $score['away'];
                $event['for'] = $scorer;
            }

            $events[] = $event;
        }

        return $events;
    }

    private function stats(Fixture $fixture, array $statistics): void
    {
        foreach ($statistics as $row) {
            $team = Team::where('api_id', $row['team']['id'])->first();
            if (! $team) {
                continue;
            }

            $s = collect($row['statistics'])->pluck('value', 'type');

            FixtureStat::updateOrCreate(['fixture_id' => $fixture->id, 'team_id' => $team->id], [
                'shots' => $this->number($s['Total Shots'] ?? null),
                'shots_on_target' => $this->number($s['Shots on Goal'] ?? null),
                'corners' => $this->number($s['Corner Kicks'] ?? null),
                'yellow_cards' => $this->number($s['Yellow Cards'] ?? 0),
                'red_cards' => $this->number($s['Red Cards'] ?? 0),
                'possession' => $this->number($s['Ball Possession'] ?? null),
            ]);
        }
    }

    private function number(mixed $value): ?int
    {
        return $value === null ? null : (int) rtrim((string) $value, '%');
    }
}
