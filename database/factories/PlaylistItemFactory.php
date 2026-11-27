<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Slide;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlaylistItem>
 */
final class PlaylistItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'playlist_id' => Playlist::factory(),
            'slide_id' => fn (array $attributes): int => Slide::factory()->create([
                'user_id' => Playlist::query()->findOrFail($attributes['playlist_id'])->user_id,
            ])->id,
            'position' => 1,
            'duration_s' => 30,
        ];
    }
}
