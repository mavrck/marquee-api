<?php

declare(strict_types=1);

namespace App\SlideData\Weather;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Active watches, warnings and advisories for a point, from the US National Weather
 * Service (free, no key; US locations only).
 */
final class NwsAlertsClient
{
    private const string URL = 'https://api.weather.gov/alerts/active';

    /**
     * @return list<NwsAlert>
     *
     * @throws LocationNotCovered when the point is outside the US.
     * @throws WeatherAlertsUnavailable when the service can't be reached or answers with an error.
     */
    public function active(float $latitude, float $longitude): array
    {
        try {
            $response = Http::withUserAgent((string) config('marquee.user_agent'))
                ->accept('application/geo+json')
                ->connectTimeout(3)
                ->timeout(10)
                ->get(self::URL, ['point' => round($latitude, 4).','.round($longitude, 4), 'status' => 'actual']);
        } catch (ConnectionException $e) {
            throw new WeatherAlertsUnavailable('The National Weather Service can\'t be reached.', previous: $e);
        }

        if (! $response->successful() || ! is_array($response->json('features'))) {
            $detail = $response->json('detail');

            if ($response->status() === 400 && is_string($detail) && str_contains($detail, 'out of bounds')) {
                throw new LocationNotCovered('The National Weather Service only covers the United States.');
            }

            throw new WeatherAlertsUnavailable(is_string($detail) ? "The National Weather Service said: {$detail}" : "The National Weather Service answered with HTTP {$response->status()}.");
        }

        $alerts = [];

        foreach ($response->json('features') as $feature) {
            $alert = $this->alert($feature['properties'] ?? []);

            if ($alert !== null) {
                $alerts[] = $alert;
            }
        }

        return $alerts;
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function alert(array $properties): ?NwsAlert
    {
        $start = $properties['onset'] ?? $properties['effective'] ?? null;
        // "expires" is when this message lapses (often before a reissue); "ends" is when
        // the event itself is over.
        $end = $properties['ends'] ?? $properties['expires'] ?? null;

        if (($properties['status'] ?? null) !== 'Actual' || ! is_string($properties['id'] ?? null)
            || ! is_string($properties['event'] ?? null) || ! is_string($start) || ! is_string($end)) {
            return null;
        }

        return new NwsAlert(
            id: $properties['id'],
            event: $properties['event'],
            headline: is_string($properties['headline'] ?? null) ? $properties['headline'] : null,
            severity: is_string($properties['severity'] ?? null) ? $properties['severity'] : 'Unknown',
            // NWS times carry the local offset; the database stores UTC.
            startsAt: CarbonImmutable::parse($start)->utc(),
            endsAt: CarbonImmutable::parse($end)->utc(),
        );
    }
}
