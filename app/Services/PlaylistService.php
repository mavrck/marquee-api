<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Models\Slide;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PlaylistService
{
    public const int MIN_DURATION_S = 1;

    public const int MAX_DURATION_S = 3600;

    public function create(User $owner, string $name): Playlist
    {
        return $owner->playlists()->create(['name' => $name]);
    }

    /**
     * Rename the playlist and replace its items with the given list, in order.
     *
     * Each item is ['id' => existing item's public ID or null for a new one,
     * 'slide_id' => slide public ID, 'duration_s' => int]. Items left out are removed.
     * Everything is checked first and saved together, so a bad item changes nothing.
     *
     * @param  list<array{id?: string|null, slide_id: string, duration_s: int}>  $items
     *
     * @throws ValidationException with errors keyed "items.<index>.<field>".
     */
    public function update(Playlist $playlist, string $name, array $items): Playlist
    {
        $resolved = $this->resolveItems($playlist, $items);

        DB::transaction(function () use ($playlist, $name, $resolved): void {
            $playlist->update(['name' => $name]);

            $keep = array_filter(array_map(fn (array $item): ?int => $item['item']?->id, $resolved));
            $playlist->items()->whereNotIn('id', $keep)->delete();

            foreach ($resolved as $index => $item) {
                $attributes = [
                    'slide_id' => $item['slide']->id,
                    'position' => $index + 1,
                    'duration_s' => $item['duration_s'],
                ];

                $item['item'] ? $item['item']->update($attributes) : $playlist->items()->create($attributes);
            }
        });

        return $playlist->refresh();
    }

    /**
     * Delete the playlist. Screens showing it are left with no playlist.
     */
    public function delete(Playlist $playlist): void
    {
        $playlist->delete();
    }

    /**
     * Add a slide to the end of the playlist.
     *
     * @throws ValidationException when the slide belongs to someone else, the duration
     *                             is out of range, or a screen showing this playlist
     *                             can't draw the slide at its size.
     */
    public function appendSlide(Playlist $playlist, Slide $slide, int $durationS): PlaylistItem
    {
        if ($slide->user_id !== $playlist->user_id) {
            throw ValidationException::withMessages([
                'slide_id' => 'The slide must belong to the same account as the playlist.',
            ]);
        }

        if (! $this->validDuration($durationS)) {
            throw ValidationException::withMessages([
                'duration_s' => $this->durationMessage(),
            ]);
        }

        if (($screen = $this->screensThatCannotShow($playlist, $slide)->first()) !== null) {
            throw ValidationException::withMessages([
                'slide_id' => $this->sizeMessage($slide, $screen),
            ]);
        }

        return $playlist->items()->create([
            'slide_id' => $slide->id,
            'position' => (int) $playlist->items()->max('position') + 1,
            'duration_s' => $durationS,
        ]);
    }

    /**
     * Names of the playlist's slides whose templates don't support the given size.
     *
     * @return list<string>
     */
    public function slidesUnsupportedAt(Playlist $playlist, int $width, int $height): array
    {
        return $playlist->items()
            ->with('slide')
            ->get()
            ->map(fn (PlaylistItem $item): Slide => $item->slide)
            ->unique('id')
            ->reject(fn (Slide $slide): bool => $slide->templateDefinition()->supportsSize($width, $height))
            ->map(fn (Slide $slide): string => $slide->name)
            ->values()
            ->all();
    }

    /**
     * Screens showing this playlist that can't draw the slide at their size.
     *
     * @return Collection<int, Screen>
     */
    public function screensThatCannotShow(Playlist $playlist, Slide $slide): Collection
    {
        $template = $slide->templateDefinition();

        return $playlist->screens
            ->reject(fn (Screen $screen): bool => $template->supportsSize($screen->width_px, $screen->height_px))
            ->values();
    }

    /**
     * Check every item and look up its slide and existing record.
     *
     * @param  list<array{id?: string|null, slide_id: string, duration_s: int}>  $items
     * @return list<array{item: PlaylistItem|null, slide: Slide, duration_s: int}>
     *
     * @throws ValidationException
     */
    private function resolveItems(Playlist $playlist, array $items): array
    {
        $existing = $playlist->items()->get()->keyBy('id');
        $slides = $playlist->user->slides()->get()->keyBy('id');
        $resolved = [];
        $errors = [];

        foreach (array_values($items) as $index => $input) {
            $itemId = isset($input['id']) ? PlaylistItem::keyFromSqid((string) $input['id']) : null;
            $item = $itemId !== null ? $existing->get($itemId) : null;

            if (isset($input['id']) && $item === null) {
                $errors["items.{$index}.id"] = 'This item isn\'t part of the playlist. Reload the page and try again.';
            }

            $slide = $slides->get(Slide::keyFromSqid((string) $input['slide_id']) ?? 0);

            if ($slide === null) {
                $errors["items.{$index}.slide_id"] = 'This slide doesn\'t exist or isn\'t yours.';
            } elseif (($screen = $this->screensThatCannotShow($playlist, $slide)->first()) !== null) {
                $errors["items.{$index}.slide_id"] = $this->sizeMessage($slide, $screen);
            }

            if (! $this->validDuration((int) $input['duration_s'])) {
                $errors["items.{$index}.duration_s"] = $this->durationMessage();
            }

            if ($slide !== null) {
                $resolved[] = ['item' => $item, 'slide' => $slide, 'duration_s' => (int) $input['duration_s']];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $resolved;
    }

    private function validDuration(int $seconds): bool
    {
        return $seconds >= self::MIN_DURATION_S && $seconds <= self::MAX_DURATION_S;
    }

    private function durationMessage(): string
    {
        return 'The duration must be between '.self::MIN_DURATION_S.' and '.self::MAX_DURATION_S.' seconds.';
    }

    private function sizeMessage(Slide $slide, Screen $screen): string
    {
        return "\"{$slide->name}\" can't be shown on \"{$screen->name}\" ({$screen->width_px} × {$screen->height_px}), which uses this playlist.";
    }
}
