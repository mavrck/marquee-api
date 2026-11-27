<?php

declare(strict_types=1);

namespace App\Templates;

use App\Models\User;
use App\SlideData\Weather\WeatherTodayData;
use Illuminate\Validation\Rule;

/**
 * Current conditions and today's summary. See docs/templates/weather.today.md.
 */
final class WeatherTodayTemplate extends WeatherTemplate
{
    /**
     * The details that can rotate on the detail line, in the order they're shown.
     */
    private const array DETAILS = ['feels_like', 'humidity', 'precip_chance', 'uv_index', 'wind_gust'];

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
            'details.*' => ['distinct', Rule::in(self::DETAILS)],
            'detail_cycle_s' => ['required', 'integer', 'between:1,60'],
            'show_clock' => ['required', 'boolean'],
            'animate_icon' => ['required', 'boolean'],
        ];
    }

    /**
     * Chosen details are kept in the standard order, not the order they were ticked.
     */
    public function normalizeInput(array $input): array
    {
        if (isset($input['details']) && is_array($input['details'])) {
            $chosen = $input['details'];
            $known = array_values(array_filter(self::DETAILS, fn (string $detail): bool => in_array($detail, $chosen, true)));
            // Unknown values stay at the end so validation can still reject them.
            $input['details'] = [...$known, ...array_values(array_diff($chosen, self::DETAILS))];
        }

        return $input;
    }

    public function deviceSettings(): array
    {
        return ['accent_day', 'accent_night', 'details', 'detail_cycle_s', 'show_clock', 'animate_icon'];
    }
}
