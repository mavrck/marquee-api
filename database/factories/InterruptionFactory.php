<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InterruptionSource;
use App\Models\Interruption;
use App\Models\Screen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Interruption>
 */
final class InterruptionFactory extends Factory
{
    /**
     * A manual message, active for the next hour.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'screen_id' => Screen::factory(),
            'source' => InterruptionSource::Manual,
            'external_id' => null,
            'title' => 'Fire drill',
            'message' => 'Fire drill at 2:00. Please leave by the east stairs.',
            'color' => '#FF3B30',
            'duration_s' => 20,
            'repeat_every_s' => 300,
            'starts_at' => now(),
            'expires_at' => now()->addHour(),
        ];
    }
}
