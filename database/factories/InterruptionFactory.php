<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InterruptionLevel;
use App\Enums\InterruptionSource;
use App\Models\Interruption;
use App\Models\Screen;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Interruption>
 */
final class InterruptionFactory extends Factory
{
    /**
     * A manual message on all the owner's screens, active for the next hour.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'source' => InterruptionSource::Manual,
            'level' => InterruptionLevel::Danger,
            'external_id' => null,
            'all_screens' => true,
            'title' => 'Fire drill',
            'message' => 'Fire drill at 2:00. Please leave by the east stairs.',
            'duration_s' => 20,
            'repeat_every_s' => 300,
            'starts_at' => now(),
            'expires_at' => now()->addHour(),
        ];
    }

    /**
     * Limited to these screens (all with the same owner).
     */
    public function onScreens(Screen ...$screens): self
    {
        return $this->state(['user_id' => $screens[0]->user_id, 'all_screens' => false])
            ->afterCreating(fn (Interruption $interruption) => $interruption->screens()->attach(array_map(fn (Screen $screen): int => $screen->id, $screens)));
    }
}
