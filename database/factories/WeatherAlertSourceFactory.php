<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\WeatherAlertLevel;
use App\Models\User;
use App\Models\WeatherAlertSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeatherAlertSource>
 */
final class WeatherAlertSourceFactory extends Factory
{
    /**
     * Severe alerts for Cincinnati, on all the owner's screens.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Cincinnati',
            'location_name' => 'Cincinnati, Ohio, United States',
            'latitude' => 39.1015,
            'longitude' => -84.5125,
            'alert_level' => WeatherAlertLevel::Severe,
            'all_screens' => true,
        ];
    }
}
