<?php

namespace App\Console\Commands;

use App\Models\Fixture;
use App\Services\ApiFootball;
use App\Services\FixtureDetails;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Descarga goles, tarjetas, cambios, alineaciones y estadísticas de los partidos
 * terminados más recientes que aún no los tienen. 1 petición por partido.
 *
 *   php artisan football:details        -> 10 partidos
 *   php artisan football:details 30     -> 30 partidos
 */
class FootballDetails extends Command
{
    protected $signature = 'football:details {limit=10 : Cuántos partidos descargar}';

    protected $description = 'Descarga incidencias y alineaciones de los últimos partidos terminados';

    public function handle(ApiFootball $api, FixtureDetails $details): int
    {
        if (! $api->enabled()) {
            $this->error('Falta API_FOOTBALL_KEY en el archivo .env');

            return self::FAILURE;
        }

        $fixtures = Fixture::finished()
            ->whereNotNull('api_id')
            ->whereNull('details_synced_at')
            ->orderByDesc('kickoff_at')
            ->limit((int) $this->argument('limit'))
            ->get();

        $done = 0;
        foreach ($fixtures as $fixture) {
            try {
                $details->sync($fixture);
                $done++;
            } catch (RuntimeException $e) {
                $this->error($e->getMessage());
                break; // normalmente es el límite diario: no tiene sentido seguir
            }
        }

        $this->info("{$done} partidos con goles, alineaciones y estadísticas. Peticiones usadas hoy: {$api->usedToday()}");

        return self::SUCCESS;
    }
}
