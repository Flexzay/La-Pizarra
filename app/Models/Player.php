<?php

namespace App\Models;

use App\Services\ApiFootball;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Player extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'synced_at' => 'datetime'];
    }

    /** La dirección de la página del jugador usa el id de API-Football (así se enlaza desde las alineaciones) */
    public function getRouteKeyName(): string
    {
        return 'api_id';
    }

    public function stats(): HasMany
    {
        return $this->hasMany(PlayerStat::class);
    }

    public function photo(): string
    {
        return ApiFootball::playerPhoto($this->api_id);
    }

    public function positionLabel(): ?string
    {
        return match ($this->position) {
            'Goalkeeper' => 'Arquero',
            'Defender' => 'Defensa',
            'Midfielder' => 'Mediocampista',
            'Attacker' => 'Delantero',
            default => $this->position,
        };
    }
}
