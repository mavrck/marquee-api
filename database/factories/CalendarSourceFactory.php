<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InterruptionLevel;
use App\Models\CalendarSource;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalendarSource>
 */
final class CalendarSourceFactory extends Factory
{
    /**
     * A team calendar, five minutes' notice, on all the owner's screens.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Team calendar',
            'ics_url' => 'https://calendar.example.com/team.ics',
            'timezone' => 'America/New_York',
            'lead_minutes' => 5,
            'level' => InterruptionLevel::Info,
            'all_screens' => true,
        ];
    }
}
