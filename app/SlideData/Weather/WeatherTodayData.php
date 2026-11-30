<?php

declare(strict_types=1);

namespace App\SlideData\Weather;

use App\Enums\WeatherUnits;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\SlideData\SlideContent;
use App\SlideData\SlideDataProvider;
use App\SlideData\SlideDataUnavailable;
use App\Support\DisplayFormat;
use Carbon\CarbonImmutable;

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
        $today = CarbonImmutable::now($screen->timezone)->toDateString();
        $i = $result->dayIndex($today) ?? throw new SlideDataUnavailable('The weather data doesn\'t include today.');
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
                    'date' => $daily['time'][$i],
                    'high' => DisplayFormat::round($daily['temperature_2m_max'][$i]),
                    'low' => DisplayFormat::round($daily['temperature_2m_min'][$i]),
                    'precip_chance' => DisplayFormat::round($daily['precipitation_probability_max'][$i] ?? null),
                    'precip_total' => isset($daily['precipitation_sum'][$i]) ? round((float) $daily['precipitation_sum'][$i], 1) : null,
                    'uv_index' => DisplayFormat::round($daily['uv_index_max'][$i] ?? null),
                    'sunrise' => DisplayFormat::clock($daily['sunrise'][$i], $screen->clock_24h),
                    'sunset' => DisplayFormat::clock($daily['sunset'][$i], $screen->clock_24h),
                ],
            ],
            dataAsOf: $result->fetchedAt,
            stale: $result->stale,
        );
    }
}
