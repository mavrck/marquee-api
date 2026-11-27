<?php

declare(strict_types=1);

namespace App\SlideData\Weather;

use App\SlideData\SlideDataUnavailable;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Current conditions and an 8-day daily forecast from Open-Meteo (free, no key).
 * One request serves both weather templates. Responses are cached per location, units
 * and time zone; the last good response is kept so an outage serves stale data
 * instead of nothing.
 */
final class OpenMeteoClient
{
    private const string URL = 'https://api.open-meteo.com/v1/forecast';

    private const string CURRENT = 'temperature_2m,apparent_temperature,relative_humidity_2m,weather_code,'
        .'wind_speed_10m,wind_direction_10m,wind_gusts_10m,is_day';

    private const string DAILY = 'weather_code,temperature_2m_max,temperature_2m_min,sunrise,sunset,'
        .'precipitation_probability_max,precipitation_sum,uv_index_max';

    /**
     * @return array{data: array<string, mixed>, fetched_at: CarbonImmutable, stale: bool}
     *
     * @throws SlideDataUnavailable
     */
    public function forecast(float $latitude, float $longitude, string $units, string $timezone): array
    {
        $key = 'open-meteo:'.md5(json_encode([round($latitude, 4), round($longitude, 4), $units, $timezone], JSON_THROW_ON_ERROR));

        if (is_array($cached = Cache::get($key))) {
            return [...$this->unpack($cached), 'stale' => false];
        }

        try {
            $response = Http::withUserAgent((string) config('marquee.user_agent'))
                ->connectTimeout(3)
                ->timeout(10)
                ->get(self::URL, [
                    'latitude' => round($latitude, 4),
                    'longitude' => round($longitude, 4),
                    'current' => self::CURRENT,
                    'daily' => self::DAILY,
                    'temperature_unit' => $units === 'metric' ? 'celsius' : 'fahrenheit',
                    'wind_speed_unit' => $units === 'metric' ? 'kmh' : 'mph',
                    'precipitation_unit' => $units === 'metric' ? 'mm' : 'inch',
                    'timezone' => $timezone,
                    'forecast_days' => 8,
                ]);

            if (! $response->successful() || ! is_array($response->json('current')) || ! is_array($response->json('daily'))) {
                throw new SlideDataUnavailable("Open-Meteo answered with HTTP {$response->status()}.");
            }

            $payload = ['data' => $response->json(), 'fetched_at' => now()->getTimestamp()];
            Cache::put($key, $payload, (int) config('marquee.weather.cache_seconds'));
            Cache::forever("{$key}:last-good", $payload);

            return [...$this->unpack($payload), 'stale' => false];
        } catch (ConnectionException|SlideDataUnavailable $e) {
            Log::warning('Weather fetch failed', ['error' => $e->getMessage()]);

            if (is_array($last = Cache::get("{$key}:last-good"))) {
                return [...$this->unpack($last), 'stale' => true];
            }

            throw new SlideDataUnavailable('Weather data is unavailable right now.', previous: $e);
        }
    }

    /**
     * @param  array{data: array<string, mixed>, fetched_at: int}  $payload
     * @return array{data: array<string, mixed>, fetched_at: CarbonImmutable}
     */
    private function unpack(array $payload): array
    {
        return ['data' => $payload['data'], 'fetched_at' => CarbonImmutable::createFromTimestamp($payload['fetched_at'])];
    }
}
