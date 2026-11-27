<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\NewsItem;
use App\Models\NewsSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsItem>
 */
final class NewsItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'news_source_id' => NewsSource::factory(),
            'guid' => sha1(fake()->unique()->uuid()),
            'title' => rtrim(fake()->sentence(8), '.'),
            'link' => fake()->url(),
            'published_at' => now()->subMinutes(fake()->numberBetween(1, 600)),
            'first_seen_at' => now(),
        ];
    }
}
