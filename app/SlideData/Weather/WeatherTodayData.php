<?php

declare(strict_types=1);

namespace App\SlideData\Weather;

use App\Enums\WeatherUnits;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\SlideData\SlideContent;
use App\SlideData\SlideDataProvider;
use App\Support\DisplayFormat;

/**
 * Content for weather.today. See docs/templates/weather.today.md.
 */
final class WeatherTodayData implements SlideDataProvider
{
    public function __construct(
        private readonly OpenMeteoClient $weather,
    ) {}

    public function content(PlaylistItem $item, Screen $screen): SlideContent
    {
        $settings = $item->slide->settings;
        $units = WeatherUnits::from($settings['units']);
        $result = $this->weather->forecast((float) $settings['location']['latitude'], (float) $settings['location']['longitude'], $units, $screen->timezone);
        $current = $result->data['current'];
        $daily = $result->data['daily'];
        $isDay = (int) $current['is_day'] === 1;
        $condition = WeatherConditions::for((int) $current['weather_code'], $isDay);

        return new SlideContent(
            content: [
                'location' => ['name' => DisplayFormat::ascii((string) $settings['location']['name'], 12)],
                'units' => $units->labels(),
                'current' => [
                    'temp' => DisplayFormat::round($current['temperature_2m']),
                    'feels_like' => DisplayFormat::round($current['apparent_temperature']),
                    'condition' => $condition['condition']->value,
                    'label' => $condition['label'],
                    'is_day' => $isDay,
                    'humidity' => DisplayFormat::round($current['relative_humidity_2m']),
                    'wind' => [
                        'speed' => DisplayFormat::round($current['wind_speed_10m']),
                        'gust' => DisplayFormat::round($current['wind_gusts_10m'] ?? null),
                        'dir' => WeatherConditions::compass((float) $current['wind_direction_10m']),
                    ],
                ],
                'today' => [
                    'date' => $daily['time'][0],
                    'high' => DisplayFormat::round($daily['temperature_2m_max'][0]),
                    'low' => DisplayFormat::round($daily['temperature_2m_min'][0]),
                    'precip_chance' => DisplayFormat::round($daily['precipitation_probability_max'][0] ?? null),
                    'precip_total' => isset($daily['precipitation_sum'][0]) ? round((float) $daily['precipitation_sum'][0], 1) : null,
                    'uv_index' => DisplayFormat::round($daily['uv_index_max'][0] ?? null),
                    'sunrise' => DisplayFormat::clock($daily['sunrise'][0], $screen->clock_24h),
                    'sunset' => DisplayFormat::clock($daily['sunset'][0], $screen->clock_24h),
                ],
            ],
            dataAsOf: $result->fetchedAt,
            stale: $result->stale,
        );
    }
}
