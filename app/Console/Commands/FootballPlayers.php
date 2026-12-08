<?php

namespace App\Console\Commands;

use App\Models\League;
use App\Services\ApiFootball;
use App\Services\FootballImport;
use Illuminate\Console\Command;
use RuntimeException;

/** Goleadores y asistidores de cada liga. 2 peticiones por liga (20 jugadores cada una). */
class FootballPlayers extends Command
{
    protected $signature = 'football:players {--league=* : IDs de liga de API-Football (por defecto todas las guardadas)}';

    protected $description = 'Descarga los goleadores y asistidores de cada liga';

    public function handle(ApiFootball $api, FootballImport $import): int
    {
        $leagues = League::when($this->option('league'), fn ($q, $ids) => $q->whereIn('api_id', $ids))->get();

        foreach ($leagues as $league) {
            try {
                $scorers = $import->topPlayers($league, 'topscorers');
                $assists = $import->topPlayers($league, 'topassists');
                $this->line("{$league->name}: {$scorers} goleadores, {$assists} asistidores");
            } catch (RuntimeException $e) {
                $this->error("{$league->name}: {$e->getMessage()}");
            }
        }

        $this->info("Listo. Peticiones usadas hoy: {$api->usedToday()}");

        return self::SUCCESS;
    }
}
