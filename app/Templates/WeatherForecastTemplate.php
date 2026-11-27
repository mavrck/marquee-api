<?php

declare(strict_types=1);

namespace App\Templates;

use App\Models\User;
use App\SlideData\Weather\WeatherForecastData;

/**
 * A 5- or 7-day forecast. See docs/templates/weather.forecast.md.
 */
final class WeatherForecastTemplate extends WeatherTemplate
{
    public function key(): string
    {
        return 'weather.forecast';
    }

    public function name(): string
    {
        return 'Weather: forecast';
    }

    public function description(): string
    {
        return 'A 5- or 7-day forecast: one column per day with an icon, high, low and chance of rain.';
    }

    public function summary(array $settings): string
    {
        return $this->locationSummary($settings).' · '.$settings['days'].' days';
    }

    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'today_label' => 'label for today',
            'precip_min_pct' => 'minimum chance of rain to show',
        ];
    }

    public function presentSettings(array $settings): array
    {
        $settings = parent::presentSettings($settings);
        // Blank in the form; saved as null (no label, so the weekday is shown).
        $settings['today_label'] ??= '';

        return $settings;
    }

    public function dataProvider(): string
    {
        return WeatherForecastData::class;
    }

    public function version(): int
    {
        return 1;
    }

    public function defaults(): array
    {
        return [
            ...$this->locationDefaults(),
            'days' => 7,
            'include_today' => true,
            'today_label' => 'TODAY',
            'highlight_today' => true,
            'precip_min_pct' => 20,
            'style' => 'columns',
        ];
    }

    public function rules(User $owner): array
    {
        return [
            ...$this->locationRules($owner),
            'days' => ['required', 'integer', 'in:5,7'],
            'include_today' => ['required', 'boolean'],
            'today_label' => ['nullable', 'string', 'max:5'],
            'highlight_today' => ['required', 'boolean'],
            'precip_min_pct' => ['required', 'integer', 'between:0,100'],
            'style' => ['required', 'in:columns'],
        ];
    }

    public function deviceSettings(): array
    {
        return ['highlight_today', 'precip_min_pct', 'style'];
    }
}
