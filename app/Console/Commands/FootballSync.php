<?php

namespace App\Console\Commands;

use App\Models\Fixture;
use App\Models\FixtureStat;
use App\Models\League;
use App\Models\Team;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Descarga datos de API-Football (https://www.api-football.com).
 *
 * Ejemplos:
 *   php artisan football:sync                    -> temporada completa de cada liga (1 petición por liga)
 *   php artisan football:sync --days=3           -> solo partidos de ayer a dentro de 3 días
 *   php artisan football:sync --live             -> solo partidos en vivo (1 petición)
 *   php artisan football:sync --days=1 --stats=10 -> además, estadísticas de 10 partidos terminados
 */
class FootballSync extends Command
{
    protected $signature = 'football:sync
        {--season= : Temporada (año de inicio). Si no se pone, se usa la del .env o se calcula}
        {--days= : Trae solo los partidos desde ayer hasta dentro de N días}
        {--live : Actualiza solo los partidos en vivo}
        {--stats=0 : Completa estadísticas de N partidos terminados (1 petición por partido)}
        {--league=* : IDs de liga de API-Football (por defecto los del .env)}';

    protected $description = 'Descarga ligas, equipos, partidos y estadísticas desde API-Football';

    private int $requests = 0;

    public function handle(): int
    {
        if (blank(config('golstats.api_football.key'))) {
            $this->error('Falta API_FOOTBALL_KEY en el archivo .env');

            return self::FAILURE;
        }

        $leagues = $this->option('league') ?: config('golstats.api_football.leagues');

        if ($this->option('live')) {
            $this->import($this->get('/fixtures', ['live' => implode('-', $leagues)]));
        } else {
            foreach ($leagues as $leagueId) {
                $params = ['league' => $leagueId, 'season' => $this->season(), 'timezone' => 'UTC'];

                if ($days = (int) $this->option('days')) {
                    $params['from'] = now('UTC')->subDay()->toDateString();
                    $params['to'] = now('UTC')->addDays($days)->toDateString();
                }

                $this->import($this->get('/fixtures', $params));
            }
        }

        if (($n = (int) $this->option('stats')) > 0) {
            $this->syncStats($n);
        }

        $this->info("Listo. Peticiones usadas: {$this->requests}");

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

    private function get(string $path, array $params): array
    {
        $this->requests++;

        $response = Http::baseUrl(config('golstats.api_football.url'))
            ->withHeaders(['x-apisports-key' => config('golstats.api_football.key')])
            ->acceptJson()
            ->timeout(30)
            ->retry(2, 1000, throw: false)
            ->get($path, $params);

        if ($response->failed()) {
            $this->error("Error HTTP {$response->status()} en {$path}");

            return [];
        }

        if (! empty($errors = $response->json('errors'))) {
            $this->error('API-Football respondió: ' . json_encode($errors, JSON_UNESCAPED_UNICODE));

            return [];
        }

        return $response->json('response') ?? [];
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

    private function syncStats(int $limit): void
    {
        $fixtures = Fixture::finished()
            ->whereNotNull('api_id')
            ->doesntHave('stats')
            ->orderByDesc('kickoff_at')
            ->limit($limit)
            ->get();

        foreach ($fixtures as $fixture) {
            foreach ($this->get('/fixtures/statistics', ['fixture' => $fixture->api_id]) as $row) {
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

        $this->line($fixtures->count() . ' partidos con estadísticas actualizadas');
    }

    private function number(mixed $value): ?int
    {
        return $value === null ? null : (int) rtrim((string) $value, '%');
    }
}
