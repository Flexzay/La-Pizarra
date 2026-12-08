<?php

namespace App\Console\Commands;

use App\Models\Fixture;
use App\Models\League;
use App\Services\ApiFootball;
use App\Services\FootballImport;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Cuotas de las casas de apuestas para los partidos de los próximos días.
 * Solo pide las fechas en las que hay partidos guardados (1 petición por liga y fecha).
 * Ojo: la API solo tiene cuotas de partidos próximos (1 a 14 días antes), no de temporadas pasadas.
 */
class FootballOdds extends Command
{
    protected $signature = 'football:odds {--days=2 : Partidos desde hoy hasta dentro de N días}';

    protected $description = 'Descarga las cuotas de las casas de apuestas para los próximos partidos';

    public function handle(ApiFootball $api, FootballImport $import): int
    {
        $pending = Fixture::whereNotIn('status', [...Fixture::FINISHED, ...Fixture::LIVE])
            ->whereBetween('kickoff_at', [now(), now()->addDays((int) $this->option('days'))->endOfDay()])
            ->get(['league_id', 'kickoff_at'])
            ->groupBy(fn (Fixture $f) => $f->league_id . '|' . $f->kickoff_at->toDateString());

        if ($pending->isEmpty()) {
            $this->warn('No hay partidos próximos guardados: no hay cuotas que buscar.');

            return self::SUCCESS;
        }

        foreach ($pending->keys() as $key) {
            [$leagueId, $date] = explode('|', $key);
            $league = League::find($leagueId);

            try {
                $this->line("{$league->name} {$date}: " . $import->odds($league, now()->parse($date)) . ' partidos con cuotas');
            } catch (RuntimeException $e) {
                $this->error("{$league->name} {$date}: {$e->getMessage()}");
            }
        }

        $this->info("Listo. Peticiones usadas hoy: {$api->usedToday()}");

        return self::SUCCESS;
    }
}
