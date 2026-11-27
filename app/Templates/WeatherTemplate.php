<?php

declare(strict_types=1);

namespace App\Templates;

use App\Enums\WeatherUnits;
use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * Settings shared by the weather templates: where, and in which units.
 */
abstract class WeatherTemplate extends Template
{
    protected const string COLOR = 'regex:/^#[0-9A-Fa-f]{6}$/';

    /**
     * @return array<string, mixed>
     */
    protected function locationDefaults(): array
    {
        return [
            'units' => WeatherUnits::Imperial->value,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'location.name' => 'location name',
            'location.latitude' => 'latitude',
            'location.longitude' => 'longitude',
        ];
    }

    /**
     * A new slide has no location yet; give the form an empty one to fill in.
     */
    public function presentSettings(array $settings): array
    {
        $settings['location'] ??= ['name' => ''];

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    protected function locationSummary(array $settings): string
    {
        return (string) ($settings['location']['name'] ?? 'No location');
    }

    /**
     * @return array<string, mixed>
     */
    protected function locationRules(User $owner): array
    {
        return [
            'location' => ['required', 'array'],
            'location.name' => ['required', 'string', 'max:12'],
            'location.latitude' => ['required', 'numeric', 'between:-90,90'],
            'location.longitude' => ['required', 'numeric', 'between:-180,180'],
            'units' => ['required', Rule::enum(WeatherUnits::class)],
        ];
    }
}
