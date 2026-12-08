<?php

namespace Database\Seeders;

use App\Models\Fixture;
use App\Models\FixtureStat;
use App\Models\League;
use App\Models\Team;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Datos de ejemplo (equipos inventados) para ver la web funcionando
 * sin gastar peticiones de API-Football.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(42); // siempre los mismos resultados

        $tz = config('golstats.display_timezone');
        $league = League::create(['name' => 'Liga Demo', 'country' => 'Demo', 'season' => now()->year]);

        // [nombre, sigla, ataque, defensa]  (1.0 = promedio; defensa < 1 = recibe menos)
        $teams = collect([
            ['Tigres FC', 'TIG', 1.35, 0.80],
            ['Halcones', 'HAL', 1.20, 0.90],
            ['Atlético Sur', 'ASU', 1.15, 1.00],
            ['Deportivo Norte', 'DNO', 1.00, 0.95],
            ['Real Andino', 'RAN', 0.85, 0.90],
            ['Unión Costa', 'UCO', 1.05, 1.15],
            ['Cóndores', 'CON', 0.95, 1.05],
            ['Independiente Valle', 'IVA', 0.90, 1.10],
            ['Sporting Montaña', 'SMO', 0.80, 1.20],
            ['Racing Puerto', 'RPU', 0.75, 1.25],
        ])->map(fn ($t) => [
            'model' => Team::create(['name' => $t[0], 'short_name' => $t[1]]),
            'atk' => $t[2],
            'def' => $t[3],
        ]);

        foreach ($this->roundRobin($teams->count()) as $r => $pairs) {
            $round = $r + 1;
            if ($round > 16) {
                break;
            }

            foreach ($pairs as $k => [$h, $a]) {
                $home = $teams[$h];
                $away = $teams[$a];
                $lambdaHome = 1.45 * $home['atk'] * $away['def'];
                $lambdaAway = 1.15 * $away['atk'] * $home['def'];

                // Rondas 1-14: jugadas. Ronda 15: hoy (una en vivo). Ronda 16: mañana.
                if ($round <= 14) {
                    $kickoff = now($tz)->startOfDay()->subWeeks(15 - $round)->addHours(15 + $k);
                    $data = ['status' => 'FT', 'minute' => 90,
                        'home_goals' => $this->poisson($lambdaHome), 'away_goals' => $this->poisson($lambdaAway)];
                } elseif ($round === 15 && $k === 0) {
                    $kickoff = now($tz)->subMinutes(67);
                    $data = ['status' => '2H', 'minute' => 67,
                        'home_goals' => $this->poisson($lambdaHome * 0.75), 'away_goals' => $this->poisson($lambdaAway * 0.75)];
                } elseif ($round === 15) {
                    $kickoff = now($tz)->addHours($k + 1)->startOfHour();
                    $data = ['status' => 'NS'];
                } else {
                    $kickoff = now($tz)->addDay()->startOfDay()->addHours(15 + $k);
                    $data = ['status' => 'NS'];
                }

                $fixture = Fixture::create([
                    'league_id' => $league->id,
                    'home_team_id' => $home['model']->id,
                    'away_team_id' => $away['model']->id,
                    'kickoff_at' => $kickoff->utc(),
                    'round' => "Jornada {$round}",
                ] + $data);

                if ($fixture->status !== 'NS') {
                    $this->fakeStats($fixture);
                }
            }
        }

        // Calcula los pronósticos de todos los partidos (incluidos los ya jugados,
        // usando solo datos anteriores a cada uno) para la página de aciertos.
        Artisan::call('predictions:compute', ['--all' => true]);
    }

    private function fakeStats(Fixture $fixture): void
    {
        $possession = mt_rand(38, 62);

        foreach ([[$fixture->home_team_id, $fixture->home_goals, $possession], [$fixture->away_team_id, $fixture->away_goals, 100 - $possession]] as [$teamId, $goals, $pos]) {
            $shots = $goals * 2 + mt_rand(6, 13);
            FixtureStat::create([
                'fixture_id' => $fixture->id,
                'team_id' => $teamId,
                'shots' => $shots,
                'shots_on_target' => min($shots, $goals + mt_rand(1, 5)),
                'corners' => mt_rand(2, 9),
                'yellow_cards' => mt_rand(0, 4),
                'red_cards' => mt_rand(1, 12) === 1 ? 1 : 0,
                'possession' => $pos,
            ]);
        }
    }

    /** Número aleatorio con distribución de Poisson (algoritmo de Knuth) */
    private function poisson(float $lambda): int
    {
        $limit = exp(-$lambda);
        $k = 0;
        $p = 1.0;
        do {
            $k++;
            $p *= mt_rand() / mt_getrandmax();
        } while ($p > $limit);

        return $k - 1;
    }

    /** Calendario "todos contra todos" ida y vuelta (método del círculo) */
    private function roundRobin(int $n): array
    {
        $idx = range(0, $n - 1);
        $rounds = [];

        for ($r = 0; $r < $n - 1; $r++) {
            $pairs = [];
            for ($i = 0; $i < $n / 2; $i++) {
                $a = $idx[$i];
                $b = $idx[$n - 1 - $i];
                $pairs[] = $r % 2 === 0 ? [$a, $b] : [$b, $a];
            }
            $rounds[] = $pairs;
            $last = array_pop($idx);
            array_splice($idx, 1, 0, [$last]);
        }

        $secondHalf = array_map(fn ($pairs) => array_map(fn ($p) => [$p[1], $p[0]], $pairs), $rounds);

        return array_merge($rounds, $secondHalf);
    }
}
