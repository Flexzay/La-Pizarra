<?php

namespace App\Console\Commands;

use App\Models\Fixture;
use App\Models\Prediction;
use App\Services\PoissonPredictor;
use Illuminate\Console\Command;

class ComputePredictions extends Command
{
    protected $signature = 'predictions:compute {--all : Recalcula también los partidos ya terminados}';

    protected $description = 'Calcula las probabilidades de los partidos con el modelo de Poisson';

    public function handle(): int
    {
        $predictor = PoissonPredictor::fromConfig();
        $saved = $skipped = 0;

        $query = Fixture::query();

        if (! $this->option('all')) {
            // Partidos por jugar o en vivo, y terminados que aún no tengan pronóstico
            $query->where(fn ($q) => $q
                ->whereNotIn('status', Fixture::FINISHED)
                ->orWhereDoesntHave('prediction'));
        }

        $query->chunkById(200, function ($fixtures) use ($predictor, &$saved, &$skipped) {
            foreach ($fixtures as $fixture) {
                $data = $predictor->predict($fixture);

                if ($data === null) {
                    $skipped++;
                    continue;
                }

                Prediction::updateOrCreate(['fixture_id' => $fixture->id], $data);
                $saved++;
            }
        });

        $this->info("Pronósticos guardados: {$saved}. Sin datos suficientes: {$skipped}.");

        return self::SUCCESS;
    }
}
