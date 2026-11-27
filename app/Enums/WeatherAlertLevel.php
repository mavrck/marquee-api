<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Which National Weather Service alerts a weather alert source turns into interruptions.
 */
enum WeatherAlertLevel: string
{
    /** Severe and extreme alerts: warnings such as tornado or blizzard warnings. */
    case Severe = 'severe';

    /** Every alert, including watches and advisories. */
    case All = 'all';

    /**
     * @return list<string>
     */
    public function nwsSeverities(): array
    {
        return match ($this) {
            self::Severe => ['Extreme', 'Severe'],
            self::All => ['Extreme', 'Severe', 'Moderate', 'Minor', 'Unknown'],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Severe => 'Warnings only (severe and extreme)',
            self::All => 'All alerts, including watches and advisories',
        };
    }
}
