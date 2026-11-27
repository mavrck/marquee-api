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
        private readonly PlaylistService $playlists,
        private readonly DeviceService $devices,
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
     * @param  array{name: string, width_px: int, height_px: int, timezone: string, brightness: int, clock_24h: bool}  $attributes
     *
     * @throws ValidationException when the playlist doesn't fit the screen.
     */
    public function createWithSettings(User $owner, array $attributes, ?Playlist $playlist): Screen
    {
        return DB::transaction(function () use ($owner, $attributes, $playlist): Screen {
            $screen = $this->create($owner, $attributes['name'], null, $attributes['width_px'], $attributes['height_px'], $attributes['timezone']);
            $screen->update(['brightness' => $attributes['brightness'], 'clock_24h' => $attributes['clock_24h']]);

            return $this->assignPlaylist($screen, $playlist);
        });
    }

    /**
     * Change a screen's settings and playlist. A new size is checked against the
     * playlist's slides, so the two can't drift apart.
     *
     * @param  array{name: string, width_px: int, height_px: int, timezone: string, brightness: int, clock_24h: bool}  $attributes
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
     * Delete the screen with its devices and their API tokens.
     */
    public function delete(Screen $screen): void
    {
        DB::transaction(function () use ($screen): void {
            foreach ($screen->devices as $device) {
                $this->devices->delete($device);
            }

            $screen->delete();
        });
    }

    /**
     * Set the playlist the screen shows, or clear it with null. Saves the screen.
     *
     * @throws ValidationException when the playlist belongs to someone else or has
     *                             a slide the screen can't draw at its size.
     */
    public function assignPlaylist(Screen $screen, ?Playlist $playlist): Screen
    {
        if ($playlist !== null) {
            if ($playlist->user_id !== $screen->user_id) {
                throw ValidationException::withMessages([
                    'playlist_id' => 'The playlist must belong to the same account as the screen.',
                ]);
            }

            $unsupported = $this->playlists->slidesUnsupportedAt($playlist, $screen->width_px, $screen->height_px);

            if ($unsupported !== []) {
                throw ValidationException::withMessages([
                    'playlist_id' => sprintf(
                        'These slides can\'t be shown at %d × %d: %s.',
                        $screen->width_px,
                        $screen->height_px,
                        implode(', ', $unsupported),
                    ),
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

        for ($i = 2; $owner->screens()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
