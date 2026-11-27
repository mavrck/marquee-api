<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Device;
use App\Models\Screen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Device>
 */
final class DeviceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'screen_id' => Screen::factory(),
            'name' => 'Matrix Portal '.fake()->unique()->numberBetween(1, 9999),
        ];
    }
}
