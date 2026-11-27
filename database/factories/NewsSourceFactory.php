<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\NewsSource;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsSource>
 */
final class NewsSourceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->company(),
            'feed_url' => fake()->url().'/feed',
            'site_url' => fake()->url(),
            'description' => null,
            'logo_path' => null,
            'accent_color' => strtoupper(fake()->hexColor()),
        ];
    }
}
