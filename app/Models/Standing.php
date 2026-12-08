<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Fila de la tabla oficial de posiciones (descargada de API-Football) */
class Standing extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['home' => 'array', 'away' => 'array'];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function league(): BelongsTo
    {
        return $this->belongsTo(League::class);
    }
}
