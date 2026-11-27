<?php

declare(strict_types=1);

namespace App\SlideData\Weather;

use App\Enums\WeatherUnits;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\SlideData\SlideContent;
use App\SlideData\SlideDataProvider;
use App\Support\DisplayFormat;
use Carbon\CarbonImmutable;

/**
 * Content for weather.forecast. See docs/templates/weather.forecast.md.
 */
final class WeatherForecastData implements SlideDataProvider
{
    public function __construct(
        private readonly OpenMeteoClient $weather,
    ) {}

    public function content(PlaylistItem $item, Screen $screen): SlideContent
    {
        $settings = $item->slide->settings;
        $units = WeatherUnits::from($settings['units']);
        $result = $this->weather->forecast((float) $settings['location']['latitude'], (float) $settings['location']['longitude'], $units, $screen->timezone);
        $daily = $result['data']['daily'];
        $first = $settings['include_today'] ? 0 : 1;
        $days = [];

        for ($i = $first; $i < $first + (int) $settings['days'] && isset($daily['time'][$i]); $i++) {
            $isToday = $i === 0;
            $condition = WeatherConditions::for((int) $daily['weather_code'][$i]);
            $label = $isToday && ($settings['today_label'] ?? null)
                ? strtoupper((string) $settings['today_label'])
                : strtoupper(CarbonImmutable::parse($daily['time'][$i])->format('D'));

            $days[] = [
                'date' => $daily['time'][$i],
                'label' => $label,
                'is_today' => $isToday,
                'condition' => $condition['condition']->value,
                'high' => DisplayFormat::round($daily['temperature_2m_max'][$i]),
                'low' => DisplayFormat::round($daily['temperature_2m_min'][$i]),
                'precip_chance' => DisplayFormat::round($daily['precipitation_probability_max'][$i] ?? null) ?? 0,
            ];
        }

        return new SlideContent(
            content: [
                'location' => ['name' => $settings['location']['name']],
                'units' => ['temp' => $units->labels()['temp']],
                'days' => $days,
            ],
            dataAsOf: $result['fetched_at'],
            stale: $result['stale'],
        );
    }
}
