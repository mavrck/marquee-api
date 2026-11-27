<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeZone;
use Illuminate\Support\Collection;

/**
 * IANA time zones for a web UI <select>.
 */
final class TimezoneOptions
{
    /**
     * Grouped by region, in FormKit's option-group format.
     *
     * @return list<array{group: string, options: list<array{value: string, label: string}>}>
     */
    public static function grouped(): array
    {
        return collect(DateTimeZone::listIdentifiers())
            ->groupBy(fn (string $zone): string => str_contains($zone, '/') ? strstr($zone, '/', true) : 'Other')
            ->map(fn (Collection $zones, string $region): array => [
                'group' => $region,
                'options' => $zones->map(fn (string $zone): array => [
                    'value' => $zone,
                    'label' => str_replace(['/', '_'], [' / ', ' '], str_contains($zone, '/') ? substr($zone, strlen($region) + 1) : $zone),
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }
}
