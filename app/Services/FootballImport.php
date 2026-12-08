<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\League;
use App\Models\Odd;
use App\Models\Player;
use App\Models\PlayerStat;
use App\Models\Standing;
use App\Models\Team;
use Illuminate\Support\Carbon;

/** Descarga de API-Football: tablas oficiales, goleadores, fichas de jugadores y cuotas */
class FootballImport
{
    public function __construct(private ApiFootball $api) {}

    /** Tabla oficial de una liga, con todos sus grupos o fases. 1 petición. Devuelve cuántas filas guardó. */
    public function standings(League $league): int
    {
        $groups = $this->api->get('/standings', ['league' => $league->api_id, 'season' => $league->season])[0]['league']['standings'] ?? [];

        if (empty($groups)) {
            return 0;
        }

        Standing::where('league_id', $league->id)->delete();

        // Los grupos pequeños (cuadrangulares) pertenecen a la fase grande que viene después en la lista.
        // Ej. Colombia: [Group A, Group B, "Primera A: Clausura", Group A, Group B, "Primera A: Apertura"]
        $names = [];
        foreach ($groups as $i => $rows) {
            $name = $rows[0]['group'] ?? $league->name;
            if (count($rows) < 10) {
                $stage = collect(array_slice($groups, $i + 1))->first(fn ($g) => count($g) >= 10);
                if ($stage) {
                    $name = trim(last(explode(':', $stage[0]['group']))) . ' · ' . $name;
                }
            }
            $names[$i] = $name;
        }

        $count = 0;
        foreach ($groups as $order => $rows) {
            foreach ($rows as $r) {
                $split = fn (array $s) => [
                    'played' => $s['played'], 'won' => $s['win'], 'drawn' => $s['draw'], 'lost' => $s['lose'],
                    'gf' => $s['goals']['for'], 'ga' => $s['goals']['against'],
                ];

                Standing::updateOrCreate(
                    ['league_id' => $league->id, 'group' => $names[$order], 'team_id' => $this->team($r['team'])->id],
                    [
                        'group_order' => $order,
                        'rank' => $r['rank'],
                        'points' => $r['points'],
                        'played' => $r['all']['played'],
                        'won' => $r['all']['win'],
                        'drawn' => $r['all']['draw'],
                        'lost' => $r['all']['lose'],
                        'gf' => $r['all']['goals']['for'] ?? 0,
                        'ga' => $r['all']['goals']['against'] ?? 0,
                        'form' => $r['form'],
                        'description' => $r['description'],
                        'home' => isset($r['home']) ? $split($r['home']) : null,
                        'away' => isset($r['away']) ? $split($r['away']) : null,
                    ],
                );
                $count++;
            }
        }

        return $count;
    }

    /** Goleadores o asistidores de una liga ($type: 'topscorers' | 'topassists'). 1 petición, 20 jugadores. */
    public function topPlayers(League $league, string $type): int
    {
        $items = $this->api->get("/players/{$type}", ['league' => $league->api_id, 'season' => $league->season]);

        foreach ($items as $item) {
            $this->savePlayer($item);
        }

        return count($items);
    }

    /** Ficha completa de un jugador en la temporada (todas sus ligas). 1 petición. */
    public function player(int $apiId, int $season): ?Player
    {
        $item = $this->api->get('/players', ['id' => $apiId, 'season' => $season])[0] ?? null;

        return $item ? $this->savePlayer($item, full: true) : null;
    }

    /**
     * Cuotas de los partidos de una liga en una fecha (todas las casas). Pide página por página.
     * Devuelve cuántos partidos quedaron con cuotas.
     */
    public function odds(League $league, Carbon $date): int
    {
        $page = 1;
        $saved = 0;

        do {
            $response = $this->api->get('/odds', [
                'league' => $league->api_id, 'season' => $league->season,
                'date' => $date->toDateString(), 'page' => $page,
            ]);

            foreach ($response as $item) {
                $fixture = Fixture::where('api_id', $item['fixture']['id'])->first();
                if (! $fixture) {
                    continue;
                }

                foreach ($item['bookmakers'] ?? [] as $bookmaker) {
                    foreach ($bookmaker['bets'] ?? [] as $bet) {
                        foreach ($bet['values'] ?? [] as $v) {
                            if ($market = $this->market($bet['name'], (string) $v['value'])) {
                                Odd::updateOrCreate(
                                    ['fixture_id' => $fixture->id, 'bookmaker' => $bookmaker['name'], 'market' => $market],
                                    ['odd' => (float) $v['odd']],
                                );
                            }
                        }
                    }
                }
                $saved++;
            }

            $page++;
        } while (count($response) === 10 && $page <= 5); // la API devuelve 10 partidos por página

        return $saved;
    }

    /** Traduce el nombre de la apuesta de la API a nuestra clave de mercado */
    private function market(string $bet, string $value): ?string
    {
        return match ($bet) {
            'Match Winner' => ['Home' => '1x2.1', 'Draw' => '1x2.X', 'Away' => '1x2.2'][$value] ?? null,
            'Double Chance' => ['Home/Draw' => 'double.1X', 'Draw/Away' => 'double.X2', 'Home/Away' => 'double.12'][$value] ?? null,
            'Both Teams Score' => ['Yes' => 'btts.yes', 'No' => 'btts.no'][$value] ?? null,
            'Goals Over/Under' => preg_match('/^(Over|Under) (\d+\.5)$/', $value, $m)
                ? 'total.' . $m[2] . '.' . strtolower($m[1]) : null,
            default => null,
        };
    }

    private function savePlayer(array $item, bool $full = false): Player
    {
        $p = $item['player'];

        $player = Player::updateOrCreate(['api_id' => $p['id']], array_filter([
            'name' => $p['name'],
            'firstname' => $p['firstname'] ?? null,
            'lastname' => $p['lastname'] ?? null,
            'age' => $p['age'] ?? null,
            'birth_date' => $p['birth']['date'] ?? null,
            'nationality' => $p['nationality'] ?? null,
            'height' => $p['height'] ?? null,
            'position' => $item['statistics'][0]['games']['position'] ?? null,
            'synced_at' => $full ? now() : null,
        ], fn ($v) => $v !== null));

        $leagues = League::pluck('id', 'api_id');

        if ($full) {
            $player->stats()->delete(); // la ficha completa reemplaza lo que había
        }

        $seen = [];
        foreach ($item['statistics'] ?? [] as $s) {
            $leagueId = $leagues[$s['league']['id']] ?? null;
            if (! $leagueId || ! ($s['games']['appearences'] ?? 0)) {
                continue; // solo ligas que seguimos y donde jugó
            }

            // Si cambió de club, a veces la API repite los mismos números con el equipo nuevo
            $signature = $leagueId . '|' . $s['games']['appearences'] . '|' . $s['games']['minutes'] . '|' . $s['goals']['total'];
            if (isset($seen[$signature])) {
                continue;
            }
            $seen[$signature] = true;

            PlayerStat::updateOrCreate(
                ['player_id' => $player->id, 'league_id' => $leagueId, 'team_id' => $this->team($s['team'])->id],
                [
                    'appearances' => (int) $s['games']['appearences'],
                    'lineups' => (int) ($s['games']['lineups'] ?? 0),
                    'minutes' => (int) ($s['games']['minutes'] ?? 0),
                    'rating' => $s['games']['rating'] !== null ? round((float) $s['games']['rating'], 2) : null,
                    'goals' => (int) ($s['goals']['total'] ?? 0),
                    'assists' => (int) ($s['goals']['assists'] ?? 0),
                    'shots' => (int) ($s['shots']['total'] ?? 0),
                    'shots_on' => (int) ($s['shots']['on'] ?? 0),
                    'key_passes' => (int) ($s['passes']['key'] ?? 0),
                    'yellow' => (int) ($s['cards']['yellow'] ?? 0) + (int) ($s['cards']['yellowred'] ?? 0),
                    'red' => (int) ($s['cards']['red'] ?? 0),
                    'penalties' => (int) ($s['penalty']['scored'] ?? 0),
                ],
            );
        }

        return $player;
    }

    private function team(array $data): Team
    {
        return Team::firstOrCreate(['api_id' => $data['id']], ['name' => $data['name'], 'logo' => $data['logo'] ?? null]);
    }
}
