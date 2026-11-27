<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Values that can rotate on weather.today's detail line, in the order they're shown.
 */
enum WeatherDetail: string
{
    case FeelsLike = 'feels_like';
    case Humidity = 'humidity';
    case PrecipChance = 'precip_chance';
    case UvIndex = 'uv_index';
    case WindGust = 'wind_gust';
}
