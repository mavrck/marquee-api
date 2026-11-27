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
}
