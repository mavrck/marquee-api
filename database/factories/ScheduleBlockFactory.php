<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ScheduleBlock;
use App\Models\Screen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleBlock>
 */
final class ScheduleBlockFactory extends Factory
{
    /**
     * Every night, 22:00 to 06:30, dimmed.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'screen_id' => Screen::factory(),
            'days' => [1, 2, 3, 4, 5, 6, 7],
            'starts_at' => '22:00',
            'ends_at' => '06:30',
            'playlist_id' => null,
            'brightness' => 10,
        ];
    }
}
