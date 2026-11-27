<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Playlist;
use App\Models\Screen;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ScreenService
{
    public function __construct(
    ) {}

    /**
     * @param  string|null  $slug  Defaults to a slug of the name, made unique for the owner.
     */
    public function create(User $owner, string $name, ?string $slug, int $width, int $height, string $timezone): Screen
    {
        return $owner->screens()->create([
            'name' => $name,
            'slug' => $slug ?? $this->uniqueSlug($owner, $name),
            'width_px' => $width,
            'height_px' => $height,
            'timezone' => $timezone,
        ]);
    }

    /**
     * Create a screen with all its settings and playlist in one step (the web UI).
     *
     * @param  array{name: string, width_px: int, height_px: int, timezone: string, brightness: int, clock_24h: bool, allow_interruptions: bool}  $attributes
     *
     * @throws ValidationException when the playlist belongs to someone else.
     */
    public function createWithSettings(User $owner, array $attributes, ?Playlist $playlist): Screen
    {
        return DB::transaction(function () use ($owner, $attributes, $playlist): Screen {
            $screen = $owner->screens()->create([...$attributes, 'slug' => $this->uniqueSlug($owner, $attributes['name'])]);

            return $this->assignPlaylist($screen, $playlist);
        });
    }

    /**
     * Change a screen's settings and playlist.
     *
     * @param  array{name: string, width_px: int, height_px: int, timezone: string, brightness: int, clock_24h: bool, allow_interruptions: bool}  $attributes
     *
     * @throws ValidationException
     */
    public function update(Screen $screen, array $attributes, ?Playlist $playlist): Screen
    {
        return DB::transaction(function () use ($screen, $attributes, $playlist): Screen {
            $screen->fill($attributes);

            return $this->assignPlaylist($screen, $playlist);
        });
    }

    /**
     * Delete the screen. It can be restored for 30 days; meanwhile its devices can't
     * sign in. Its devices and their tokens go when it's deleted for good.
     */
    public function delete(Screen $screen): void
    {
        $screen->delete();
    }

    /**
     * Set the playlist the screen shows, or clear it with null. Saves the screen.
     *
     * @throws ValidationException when the playlist belongs to someone else.
     */
    public function assignPlaylist(Screen $screen, ?Playlist $playlist): Screen
    {
        if ($playlist !== null) {
            if ($playlist->user_id !== $screen->user_id) {
                throw ValidationException::withMessages([
                    'playlist_id' => 'The playlist must belong to the same account as the screen.',
                ]);
            }
        }

        $screen->playlist()->associate($playlist)->save();

        return $screen;
    }

    private function uniqueSlug(User $owner, string $name): string
    {
        $base = Str::slug($name) ?: 'screen';
        $slug = $base;

        // Deleted screens keep their slug, so they can be restored.
        for ($i = 2; $owner->screens()->withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
