<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\WeatherAlertLevel;
use App\Http\Requests\Concerns\ResolvesOwnScreens;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared by store and update. Whether the place is covered is checked by
 * WeatherAlertService, which asks the National Weather Service.
 */
final class WeatherAlertSourceRequest extends FormRequest
{
    use ResolvesOwnScreens;

    public function authorize(): bool
    {
        $source = $this->route('weather_alert_source');

        return $source === null || $this->user()->can('update', $source);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'location_name' => ['required', 'string', 'max:120'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'alert_level' => ['required', Rule::enum(WeatherAlertLevel::class)],
            'all_screens' => ['required', 'boolean'],
            'screen_ids' => ['array'],
            'screen_ids.*' => ['string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'location_name' => 'place',
            'alert_level' => 'alerts',
            'screen_ids' => 'screens',
        ];
    }

    /**
     * @return array{name: string, location_name: string, latitude: float, longitude: float, alert_level: WeatherAlertLevel, all_screens: bool}
     */
    public function sourceAttributes(): array
    {
        return [
            'name' => trim((string) $this->validated('name')),
            'location_name' => trim((string) $this->validated('location_name')),
            'latitude' => round((float) $this->validated('latitude'), 4),
            'longitude' => round((float) $this->validated('longitude'), 4),
            'alert_level' => WeatherAlertLevel::from((string) $this->validated('alert_level')),
            'all_screens' => (bool) $this->validated('all_screens'),
        ];
    }
}
