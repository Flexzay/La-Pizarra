<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente de API-Football. Cuenta las peticiones del día (el plan gratis permite 100,
 * y el contador de la API se reinicia a las 00:00 UTC).
 */
class ApiFootball
{
    public function enabled(): bool
    {
        return filled(config('golstats.api_football.key'));
    }

    public function usedToday(): int
    {
        return (int) Cache::get($this->counterKey(), 0);
    }

    /** Devuelve el arreglo "response" de la API. Lanza una excepción si algo falla. */
    public function get(string $path, array $params = []): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException('Falta API_FOOTBALL_KEY en el archivo .env');
        }

        Cache::add($this->counterKey(), 0, now()->addDays(2));
        Cache::increment($this->counterKey());

        $response = Http::baseUrl(config('golstats.api_football.url'))
            ->withHeaders(['x-apisports-key' => config('golstats.api_football.key')])
            ->acceptJson()
            ->timeout(30)
            ->retry(2, 1000, throw: false)
            ->get($path, $params);

        if ($response->failed()) {
            throw new RuntimeException("Error HTTP {$response->status()} en {$path}");
        }

        if (! empty($errors = $response->json('errors'))) {
            throw new RuntimeException('API-Football respondió: ' . json_encode($errors, JSON_UNESCAPED_UNICODE));
        }

        return $response->json('response') ?? [];
    }

    /** Foto del jugador. Las imágenes no cuentan como peticiones del plan. */
    public static function playerPhoto(int $playerId): string
    {
        return "https://media.api-sports.io/football/players/{$playerId}.png";
    }

    private function counterKey(): string
    {
        return 'api-football:requests:' . now('UTC')->toDateString();
    }
}
