<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Equipos que el usuario marcó como favoritos */
    public function favoriteTeams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'favorites')->withTimestamps();
    }

    private ?array $favoriteIdsCache = null;

    /** IDs de sus equipos favoritos (se consulta una sola vez por petición) */
    public function favoriteTeamIds(): array
    {
        return $this->favoriteIdsCache ??= $this->favoriteTeams()->pluck('teams.id')->all();
    }

    public function isFavorite(Team $team): bool
    {
        return in_array($team->id, $this->favoriteTeamIds(), true);
    }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->name, 0, 1));
    }
}
