<?php

namespace App\Models;

use App\Services\Markets;
use Illuminate\Database\Eloquent\Model;

class Prediction extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'home_win' => 'float',
            'draw' => 'float',
            'away_win' => 'float',
            'home_xg' => 'float',
            'away_xg' => 'float',
            'over_2_5' => 'float',
            'btts' => 'float',
            'likely_prob' => 'float',
        ];
    }

    private ?array $marketsCache = null;

    /** Mercados tipo casa de apuestas (líneas .5, doble oportunidad, marcadores...) */
    public function markets(): array
    {
        return $this->marketsCache ??= Markets::fromPrediction($this);
    }

    /** Resultado más probable: H (local), D (empate) o A (visitante) */
    public function pick(): string
    {
        $max = max($this->home_win, $this->draw, $this->away_win);

        return match (true) {
            $max === $this->home_win => 'H',
            $max === $this->away_win => 'A',
            default => 'D',
        };
    }
}
