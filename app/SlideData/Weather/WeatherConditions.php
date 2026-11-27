<?php

declare(strict_types=1);

namespace App\SlideData\Weather;

/**
 * Open-Meteo's WMO weather codes mapped to Marquee's conditions and labels.
 * See docs/templates/weather-conditions.md.
 */
final class WeatherConditions
{
    /**
     * WMO code => [condition, daytime label, nighttime label].
     */
    private const array CODES = [
        0 => ['clear', 'Sunny', 'Clear'],
        1 => ['mostly_clear', 'Mostly Sunny', 'Mostly Clear'],
        2 => ['partly_cloudy', 'Partly Cloudy', 'Partly Cloudy'],
        3 => ['cloudy', 'Overcast', 'Overcast'],
        45 => ['fog', 'Foggy', 'Foggy'],
        48 => ['fog', 'Foggy', 'Foggy'],
        51 => ['drizzle', 'Drizzle', 'Drizzle'],
        53 => ['drizzle', 'Drizzle', 'Drizzle'],
        55 => ['drizzle', 'Drizzle', 'Drizzle'],
        56 => ['freezing_rain', 'Freezing Drizzle', 'Freezing Drizzle'],
        57 => ['freezing_rain', 'Freezing Drizzle', 'Freezing Drizzle'],
        61 => ['rain', 'Light Rain', 'Light Rain'],
        63 => ['rain', 'Rain', 'Rain'],
        65 => ['heavy_rain', 'Heavy Rain', 'Heavy Rain'],
        66 => ['freezing_rain', 'Freezing Rain', 'Freezing Rain'],
        67 => ['freezing_rain', 'Freezing Rain', 'Freezing Rain'],
        71 => ['snow', 'Light Snow', 'Light Snow'],
        73 => ['snow', 'Snow', 'Snow'],
        75 => ['heavy_snow', 'Heavy Snow', 'Heavy Snow'],
        77 => ['snow', 'Snow Grains', 'Snow Grains'],
        80 => ['rain', 'Showers', 'Showers'],
        81 => ['rain', 'Showers', 'Showers'],
        82 => ['heavy_rain', 'Heavy Showers', 'Heavy Showers'],
        85 => ['snow', 'Snow Showers', 'Snow Showers'],
        86 => ['snow', 'Snow Showers', 'Snow Showers'],
        95 => ['thunderstorm', 'Thunderstorm', 'Thunderstorm'],
        96 => ['thunderstorm', 'T-Storm + Hail', 'T-Storm + Hail'],
        99 => ['thunderstorm', 'T-Storm + Hail', 'T-Storm + Hail'],
    ];

    /**
     * @return array{condition: string, label: string}
     */
    public static function for(int $code, bool $isDay = true): array
    {
        [$condition, $day, $night] = self::CODES[$code] ?? ['cloudy', 'Unknown', 'Unknown'];

        return ['condition' => $condition, 'label' => $isDay ? $day : $night];
    }

    /**
     * 8-point compass direction for a bearing in degrees.
     */
    public static function compass(float $degrees): string
    {
        $points = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];

        return $points[(int) round(fmod(fmod($degrees, 360) + 360, 360) / 45) % 8];
    }
}
