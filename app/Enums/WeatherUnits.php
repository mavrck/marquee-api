<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The units a weather slide shows: Fahrenheit and mph, or Celsius and km/h.
 */
enum WeatherUnits: string
{
    case Imperial = 'imperial';
    case Metric = 'metric';

    /**
     * Unit labels for the display, as sent in the slide content.
     *
     * @return array{temp: string, speed: string, precip: string}
     */
    public function labels(): array
    {
        return match ($this) {
            self::Imperial => ['temp' => 'F', 'speed' => 'mph', 'precip' => 'in'],
            self::Metric => ['temp' => 'C', 'speed' => 'km/h', 'precip' => 'mm'],
        };
    }

    /**
     * Open-Meteo's query parameters for these units.
     *
     * @return array{temperature_unit: string, wind_speed_unit: string, precipitation_unit: string}
     */
    public function openMeteoParameters(): array
    {
        return match ($this) {
            self::Imperial => ['temperature_unit' => 'fahrenheit', 'wind_speed_unit' => 'mph', 'precipitation_unit' => 'inch'],
            self::Metric => ['temperature_unit' => 'celsius', 'wind_speed_unit' => 'kmh', 'precipitation_unit' => 'mm'],
        };
    }

    public function temperatureSymbol(): string
    {
        return '°'.$this->labels()['temp'];
    }
}
