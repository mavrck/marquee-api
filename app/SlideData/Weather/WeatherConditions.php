<?php

declare(strict_types=1);

namespace App\SlideData\Weather;

use App\Enums\WeatherCondition;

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
        0 => [WeatherCondition::Clear, 'Sunny', 'Clear'],
        1 => [WeatherCondition::MostlyClear, 'Mostly Sunny', 'Mostly Clear'],
        2 => [WeatherCondition::PartlyCloudy, 'Partly Cloudy', 'Partly Cloudy'],
        3 => [WeatherCondition::Cloudy, 'Overcast', 'Overcast'],
        45 => [WeatherCondition::Fog, 'Foggy', 'Foggy'],
        48 => [WeatherCondition::Fog, 'Foggy', 'Foggy'],
        51 => [WeatherCondition::Drizzle, 'Drizzle', 'Drizzle'],
        53 => [WeatherCondition::Drizzle, 'Drizzle', 'Drizzle'],
        55 => [WeatherCondition::Drizzle, 'Drizzle', 'Drizzle'],
        56 => [WeatherCondition::FreezingRain, 'Freezing Drizzle', 'Freezing Drizzle'],
        57 => [WeatherCondition::FreezingRain, 'Freezing Drizzle', 'Freezing Drizzle'],
        61 => [WeatherCondition::Rain, 'Light Rain', 'Light Rain'],
        63 => [WeatherCondition::Rain, 'Rain', 'Rain'],
        65 => [WeatherCondition::HeavyRain, 'Heavy Rain', 'Heavy Rain'],
        66 => [WeatherCondition::FreezingRain, 'Freezing Rain', 'Freezing Rain'],
        67 => [WeatherCondition::FreezingRain, 'Freezing Rain', 'Freezing Rain'],
        71 => [WeatherCondition::Snow, 'Light Snow', 'Light Snow'],
        73 => [WeatherCondition::Snow, 'Snow', 'Snow'],
        75 => [WeatherCondition::HeavySnow, 'Heavy Snow', 'Heavy Snow'],
        77 => [WeatherCondition::Snow, 'Snow Grains', 'Snow Grains'],
        80 => [WeatherCondition::Rain, 'Showers', 'Showers'],
        81 => [WeatherCondition::Rain, 'Showers', 'Showers'],
        82 => [WeatherCondition::HeavyRain, 'Heavy Showers', 'Heavy Showers'],
        85 => [WeatherCondition::Snow, 'Snow Showers', 'Snow Showers'],
        86 => [WeatherCondition::Snow, 'Snow Showers', 'Snow Showers'],
        95 => [WeatherCondition::Thunderstorm, 'Thunderstorm', 'Thunderstorm'],
        96 => [WeatherCondition::Thunderstorm, 'T-Storm + Hail', 'T-Storm + Hail'],
        99 => [WeatherCondition::Thunderstorm, 'T-Storm + Hail', 'T-Storm + Hail'],
    ];

    /**
     * @return array{condition: WeatherCondition, label: string}
     */
    public static function for(int $code, bool $isDay = true): array
    {
        [$condition, $day, $night] = self::CODES[$code] ?? [WeatherCondition::Cloudy, 'Unknown', 'Unknown'];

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
