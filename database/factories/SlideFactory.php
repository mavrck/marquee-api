<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Slide;
use App\Models\User;
use App\Templates\WeatherTodayTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Slides default to the weather.today template with valid settings.
 *
 * @extends Factory<Slide>
 */
final class SlideFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $template = new WeatherTodayTemplate;

        return [
            'user_id' => User::factory(),
            'name' => 'Weather today',
            'template' => $template->key(),
            'template_version' => $template->version(),
            'settings' => [
                ...$template->defaults(),
                'location' => ['name' => 'CINCINNATI', 'latitude' => 39.1015, 'longitude' => -84.5125],
            ],
        ];
    }
}
