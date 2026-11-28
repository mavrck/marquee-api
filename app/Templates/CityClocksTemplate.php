<?php

declare(strict_types=1);

namespace App\Templates;

use App\Enums\ClockStyle;
use App\Models\User;
use App\SlideData\Clock\CityClocksData;
use Illuminate\Validation\Rule;

/**
 * The current time in one to four cities, as analog or digital clocks.
 * See docs/templates/clock.cities.md.
 */
final class CityClocksTemplate extends Template
{
    public const string KEY = 'clock.cities';

    public const int MAX_CITIES = 4;

    public const int NAME_LENGTH = 12;

    public function key(): string
    {
        return self::KEY;
    }

    public function name(): string
    {
        return 'City clocks';
    }

    public function description(): string
    {
        return 'The time in up to four cities, as analog or digital clocks.';
    }

    public function summary(array $settings): string
    {
        $names = array_column($settings['cities'] ?? [], 'name');

        if ($names === []) {
            return 'No cities yet';
        }

        return implode(', ', $names).' · '.(($settings['style'] ?? '') === ClockStyle::Analog->value ? 'analog' : 'digital');
    }

    public function attributes(): array
    {
        return [
            'cities' => 'cities',
            'cities.*.name' => 'city name',
            'cities.*.timezone' => 'time zone',
            'style' => 'clock style',
        ];
    }

    public function normalizeInput(array $input): array
    {
        if (isset($input['cities']) && is_array($input['cities'])) {
            $input['cities'] = array_values(array_map(fn (mixed $city): mixed => is_array($city) ? [
                'name' => trim((string) ($city['name'] ?? '')),
                'timezone' => trim((string) ($city['timezone'] ?? '')),
            ] : $city, $input['cities']));
        }

        return $input;
    }

    public function dataProvider(): string
    {
        return CityClocksData::class;
    }

    public function version(): int
    {
        return 1;
    }

    public function defaults(): array
    {
        return [
            'cities' => [],
            'style' => ClockStyle::Digital->value,
        ];
    }

    public function rules(User $owner): array
    {
        return [
            'cities' => ['required', 'array', 'min:1', 'max:'.self::MAX_CITIES],
            'cities.*' => ['array:name,timezone'],
            'cities.*.name' => ['required', 'string', 'max:'.self::NAME_LENGTH],
            'cities.*.timezone' => ['required', 'timezone:all'],
            'style' => ['required', Rule::enum(ClockStyle::class)],
        ];
    }

    public function deviceSettings(): array
    {
        return ['style'];
    }
}
