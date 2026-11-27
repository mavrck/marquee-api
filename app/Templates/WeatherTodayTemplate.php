<?php

declare(strict_types=1);

namespace App\Templates;

use App\Models\User;
use App\SlideData\Weather\WeatherTodayData;

/**
 * Current conditions and today's summary. See docs/templates/weather.today.md.
 */
final class WeatherTodayTemplate extends WeatherTemplate
{
    public function key(): string
    {
        return 'weather.today';
    }

    public function name(): string
    {
        return 'Weather: today';
    }

    public function description(): string
    {
        return 'Current conditions with an animated icon, today\'s high and low, wind, and sunrise or sunset.';
    }

    public function summary(array $settings): string
    {
        return $this->locationSummary($settings).' · '.($settings['units'] === 'metric' ? '°C' : '°F');
    }

    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'accent_day' => 'daytime accent color',
            'accent_night' => 'nighttime accent color',
            'details' => 'rotating details',
            'detail_cycle_s' => 'time per detail',
        ];
    }

    public function dataProvider(): string
    {
        return WeatherTodayData::class;
    }

    public function version(): int
    {
        return 1;
    }

    public function defaults(): array
    {
        return [
            ...$this->locationDefaults(),
            'accent_day' => '#FFAA28',
            'accent_night' => '#AA96FF',
            'details' => ['feels_like', 'humidity', 'precip_chance'],
            'detail_cycle_s' => 4,
            'show_clock' => true,
            'animate_icon' => true,
        ];
    }

    public function rules(User $owner): array
    {
        return [
            ...$this->locationRules($owner),
            'accent_day' => ['required', self::COLOR],
            'accent_night' => ['required', self::COLOR],
            'details' => ['required', 'array', 'min:1'],
            'details.*' => ['distinct', 'in:feels_like,humidity,precip_chance,uv_index,wind_gust'],
            'detail_cycle_s' => ['required', 'integer', 'between:1,60'],
            'show_clock' => ['required', 'boolean'],
            'animate_icon' => ['required', 'boolean'],
        ];
    }

    public function deviceSettings(): array
    {
        return ['accent_day', 'accent_night', 'details', 'detail_cycle_s', 'show_clock', 'animate_icon'];
    }
}
