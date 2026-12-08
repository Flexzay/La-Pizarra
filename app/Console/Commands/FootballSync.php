<?php

namespace App\Console\Commands;

use App\Models\Fixture;
use App\Models\League;
use App\Models\Team;
use App\Services\ApiFootball;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Descarga datos de API-Football (https://www.api-football.com).
 *
 * Ejemplos (goles y alineaciones: ver football:details):
 *   php artisan football:sync                       -> temporada completa de cada liga (1 petición por liga)
 *   php artisan football:sync --days=3              -> solo partidos de ayer a dentro de 3 días
 *   php artisan football:sync --live                -> solo partidos en vivo (1 petición)
 */
class FootballSync extends Command
{
    protected $signature = 'football:sync
        {--season= : Temporada (año de inicio). Si no se pone, se usa la del .env o se calcula}
        {--days= : Trae solo los partidos desde ayer hasta dentro de N días}
        {--live : Actualiza solo los partidos en vivo}
        {--league=* : IDs de liga de API-Football (por defecto los del .env)}';

    protected $description = 'Descarga ligas, equipos y partidos desde API-Football';

    private int $requests = 0;

    public function handle(ApiFootball $api): int
    {
        if (! $api->enabled()) {
            $this->error('Falta API_FOOTBALL_KEY en el archivo .env');

            return self::FAILURE;
        }

        $leagues = $this->option('league') ?: config('golstats.api_football.leagues');

        if ($this->option('live')) {
            $this->import($this->get($api, '/fixtures', ['live' => implode('-', $leagues)]));
        } else {
            foreach ($leagues as $leagueId) {
                $params = ['league' => $leagueId, 'season' => $this->season(), 'timezone' => 'UTC'];

                if ($days = (int) $this->option('days')) {
                    $params['from'] = now('UTC')->subDay()->toDateString();
                    $params['to'] = now('UTC')->addDays($days)->toDateString();
                }

                $this->import($this->get($api, '/fixtures', $params));
            }
        }

        $this->info("Listo. Peticiones usadas: {$this->requests} (hoy en total: {$api->usedToday()})");

        return self::SUCCESS;
    }

    private function season(): int
    {
        if ($season = $this->option('season') ?: config('golstats.api_football.season')) {
            return (int) $season;
        }

        // Ligas europeas: la temporada empieza a mitad de año
        return now()->month >= 7 ? now()->year : now()->year - 1;
    }

    private function get(ApiFootball $api, string $path, array $params): array
    {
        $this->requests++;

        try {
            return $api->get($path, $params);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return [];
        }
    }

    private function import(array $items): void
    {
        foreach ($items as $item) {
            $league = League::updateOrCreate(['api_id' => $item['league']['id']], [
                'name' => $item['league']['name'],
                'country' => $item['league']['country'] ?? null,
                'season' => $item['league']['season'],
                'logo' => $item['league']['logo'] ?? null,
            ]);

            $home = $this->team($item['teams']['home']);
            $away = $this->team($item['teams']['away']);

            Fixture::updateOrCreate(['api_id' => $item['fixture']['id']], [
                'league_id' => $league->id,
                'home_team_id' => $home->id,
                'away_team_id' => $away->id,
                'kickoff_at' => Carbon::parse($item['fixture']['date'])->utc(),
                'round' => $item['league']['round'] ?? null,
                'status' => $item['fixture']['status']['short'],
                'minute' => $item['fixture']['status']['elapsed'],
                'home_goals' => $item['goals']['home'],
                'away_goals' => $item['goals']['away'],
            ]);
        }

        $this->line(count($items) . ' partidos importados o actualizados');
    }

    private function team(array $data): Team
    {
        return Team::updateOrCreate(['api_id' => $data['id']], [
            'name' => $data['name'],
            'logo' => $data['logo'] ?? null,
        ]);
    }
}
