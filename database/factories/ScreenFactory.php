<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Screen;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Screen>
 */
final class ScreenFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(2, true));

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'width_px' => 256,
            'height_px' => 64,
            'timezone' => 'America/New_York',
            'brightness' => 70,
            'clock_24h' => false,
        ];
    }

    public function size(int $width, int $height): static
    {
        return $this->state(['width_px' => $width, 'height_px' => $height]);
    }
}
