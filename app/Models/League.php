<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class League extends Model
{
    protected $guarded = [];

    public function fixtures(): HasMany
    {
        return $this->hasMany(Fixture::class);
    }

    /** Ligas que se juegan en un solo año (enero a diciembre) en lugar de agosto a mayo */
    private const CALENDAR_YEAR = ['Colombia', 'Argentina', 'Brazil', 'Chile', 'Ecuador', 'Peru', 'Uruguay', 'USA', 'Japan', 'Sweden', 'Norway'];

    private const COUNTRIES = [
        'England' => 'Inglaterra', 'Spain' => 'España', 'Italy' => 'Italia', 'Germany' => 'Alemania',
        'France' => 'Francia', 'World' => 'Europa', 'Brazil' => 'Brasil', 'Peru' => 'Perú',
        'Netherlands' => 'Países Bajos', 'Belgium' => 'Bélgica', 'Mexico' => 'México', 'USA' => 'Estados Unidos',
        'Japan' => 'Japón', 'Sweden' => 'Suecia', 'Norway' => 'Noruega', 'Turkey' => 'Turquía',
    ];

    /** "2024/25" o "2024" según el calendario de la liga */
    public function seasonLabel(): string
    {
        return in_array($this->country, self::CALENDAR_YEAR, true)
            ? (string) $this->season
            : $this->season . '/' . substr((string) ($this->season + 1), -2);
    }

    /** País en español */
    public function countryName(): string
    {
        return self::COUNTRIES[$this->country] ?? (string) $this->country;
    }
}
