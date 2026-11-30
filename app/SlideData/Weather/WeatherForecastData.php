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
        $daily = $result->data['daily'];
        $today = CarbonImmutable::now($screen->timezone)->toDateString();
        $todayIndex = $result->dayIndex($today) ?? throw new SlideDataUnavailable('The weather data doesn\'t include today.');
        $first = $todayIndex + ($settings['include_today'] ? 0 : 1);
        $days = [];

        for ($i = $first; $i < $first + (int) $settings['days'] && isset($daily['time'][$i]); $i++) {
            $isToday = $i === $todayIndex;
            $condition = WeatherConditions::for((int) $daily['weather_code'][$i]);
            $todayLabel = DisplayFormat::ascii((string) ($settings['today_label'] ?? ''), 5);
            $label = $isToday && $todayLabel !== ''
                ? strtoupper($todayLabel)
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
                'location' => ['name' => DisplayFormat::ascii((string) $settings['location']['name'], 12)],
                'units' => ['temp' => $units->labels()['temp']],
                'days' => $days,
            ],
            dataAsOf: $result->fetchedAt,
            stale: $result->stale,
        );
    }
}
