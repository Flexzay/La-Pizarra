<?php

namespace App\Console\Commands;

use App\Models\League;
use App\Services\ApiFootball;
use App\Services\FootballImport;
use Illuminate\Console\Command;
use RuntimeException;

/** Tabla oficial de posiciones de cada liga, con sus fases y grupos. 1 petición por liga. */
class FootballStandings extends Command
{
    protected $signature = 'football:standings {--league=* : IDs de liga de API-Football (por defecto todas las guardadas)}';

    protected $description = 'Descarga la tabla oficial de posiciones de cada liga';

    public function handle(ApiFootball $api, FootballImport $import): int
    {
        $leagues = League::when($this->option('league'), fn ($q, $ids) => $q->whereIn('api_id', $ids))->get();

        foreach ($leagues as $league) {
            try {
                $this->line("{$league->name}: {$import->standings($league)} filas");
            } catch (RuntimeException $e) {
                $this->error("{$league->name}: {$e->getMessage()}");
            }
        }

        $this->info("Listo. Peticiones usadas hoy: {$api->usedToday()}");

        return self::SUCCESS;
    }
}
