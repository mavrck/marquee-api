<?php

declare(strict_types=1);

namespace App\SlideData\Weather;

use Carbon\CarbonImmutable;

/**
 * One Open-Meteo forecast response, with when it was fetched and whether it's an older
 * copy served because Open-Meteo is unreachable.
 */
final readonly class OpenMeteoForecast
{
    /**
     * @param  array<string, mixed>  $data  Open-Meteo's JSON, including "current" and "daily".
     */
    public function __construct(
        public array $data,
        public CarbonImmutable $fetchedAt,
        public bool $stale,
    ) {}

    /**
     * Where a date (YYYY-MM-DD in the screen's time zone) is in the daily forecast, or null
     * if the data doesn't include it. Day 0 isn't always today: cached data fetched before
     * midnight starts with yesterday.
     */
    public function dayIndex(string $date): ?int
    {
        $index = array_search($date, $this->data['daily']['time'] ?? [], true);

        return is_int($index) ? $index : null;
    }
}
