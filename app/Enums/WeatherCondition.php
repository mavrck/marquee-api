<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The weather conditions the firmware has icons for. See docs/templates/weather-conditions.md.
 */
enum WeatherCondition: string
{
    case Clear = 'clear';
    case MostlyClear = 'mostly_clear';
    case PartlyCloudy = 'partly_cloudy';
    case Cloudy = 'cloudy';
    case Fog = 'fog';
    case Drizzle = 'drizzle';
    case Rain = 'rain';
    case HeavyRain = 'heavy_rain';
    case FreezingRain = 'freezing_rain';
    case Snow = 'snow';
    case HeavySnow = 'heavy_snow';
    case Thunderstorm = 'thunderstorm';
}
