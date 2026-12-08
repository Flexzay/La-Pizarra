<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Fixture extends Model
{
    // Códigos de estado de API-Football
    public const FINISHED = ['FT', 'AET', 'PEN'];
    public const LIVE = ['1H', 'HT', '2H', 'ET', 'BT', 'P', 'LIVE', 'INT'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'kickoff_at' => 'datetime',
            'details_synced_at' => 'datetime',
            'events' => 'array',
            'lineups' => 'array',
        ];
    }

    public function league(): BelongsTo
    {
        return $this->belongsTo(League::class);
    }

    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    public function stats(): HasMany
    {
        return $this->hasMany(FixtureStat::class);
    }

    public function prediction(): HasOne
    {
        return $this->hasOne(Prediction::class);
    }

    public function scopeFinished(Builder $query): void
    {
        $query->whereIn('status', self::FINISHED)->whereNotNull('home_goals')->whereNotNull('away_goals');
    }

    public function scopeLive(Builder $query): void
    {
        $query->whereIn('status', self::LIVE);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, self::FINISHED, true);
    }

    public function isLive(): bool
    {
        return in_array($this->status, self::LIVE, true);
    }

    public function hasScore(): bool
    {
        return $this->home_goals !== null && ($this->isLive() || $this->isFinished());
    }

    /** H (ganó local), D (empate), A (ganó visitante) */
    public function result(): ?string
    {
        if (! $this->isFinished()) {
            return null;
        }

        return match ($this->home_goals <=> $this->away_goals) {
            1 => 'H',
            0 => 'D',
            -1 => 'A',
        };
    }

    public function goalsFor(int $teamId): int
    {
        return $teamId === (int) $this->home_team_id ? (int) $this->home_goals : (int) $this->away_goals;
    }

    public function goalsAgainst(int $teamId): int
    {
        return $teamId === (int) $this->home_team_id ? (int) $this->away_goals : (int) $this->home_goals;
    }

    /** G (ganó), E (empató), P (perdió) desde el punto de vista de un equipo */
    public function letterFor(int $teamId): string
    {
        return match ($this->goalsFor($teamId) <=> $this->goalsAgainst($teamId)) {
            1 => 'G',
            0 => 'E',
            -1 => 'P',
        };
    }

    public function localKickoff(): Carbon
    {
        return $this->kickoff_at->copy()->timezone(config('golstats.display_timezone'));
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->status === 'HT' => 'Descanso',
            $this->isLive() => ($this->minute ?? '') . "'",
            $this->isFinished() => 'Final',
            in_array($this->status, ['PST', 'CANC', 'ABD', 'SUSP'], true) => 'Aplazado',
            default => $this->localKickoff()->format('H:i'),
        };
    }
}
