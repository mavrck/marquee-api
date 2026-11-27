<?php

declare(strict_types=1);

namespace App\SlideData\Weather;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Finds places by name with Open-Meteo's geocoding API (free, no key), so a weather
 * slide's location can be picked from a list instead of typed as coordinates.
 */
final class OpenMeteoGeocoder
{
    private const string URL = 'https://geocoding-api.open-meteo.com/v1/search';

    private const int RESULTS = 8;

    private const int CACHE_SECONDS = 86400;

    /**
     * @return list<array{name: string, region: string|null, country: string|null, latitude: float, longitude: float, timezone: string|null}>
     *
     * @throws RuntimeException when Open-Meteo can't be reached or answers with an error
     */
    public function search(string $query): array
    {
        $query = trim($query);
        $key = 'open-meteo-geocoding:'.md5(mb_strtolower($query));

        return Cache::remember($key, self::CACHE_SECONDS, function () use ($query): array {
            try {
                $response = Http::withUserAgent((string) config('marquee.user_agent'))
                    ->connectTimeout(3)
                    ->timeout(10)
                    ->get(self::URL, [
                        'name' => $query,
                        'count' => self::RESULTS,
                        'language' => 'en',
                        'format' => 'json',
                    ]);
            } catch (ConnectionException $e) {
                Log::warning('Place search failed', ['query' => $query, 'error' => $e->getMessage()]);

                throw new RuntimeException('Place search is unavailable right now. Try again, or enter the coordinates.', previous: $e);
            }

            if (! $response->successful()) {
                Log::warning('Place search failed', ['query' => $query, 'status' => $response->status()]);

                throw new RuntimeException('Place search is unavailable right now. Try again, or enter the coordinates.');
            }

            // No matches: Open-Meteo leaves "results" out entirely.
            $results = $response->json('results') ?? [];

            return array_values(array_map(fn (array $place): array => [
                'name' => (string) $place['name'],
                'region' => $place['admin1'] ?? null,
                'country' => $place['country'] ?? null,
                'latitude' => round((float) $place['latitude'], 4),
                'longitude' => round((float) $place['longitude'], 4),
                'timezone' => $place['timezone'] ?? null,
            ], is_array($results) ? $results : []));
        });
    }
}
