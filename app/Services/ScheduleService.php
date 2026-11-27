<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Playlist;
use App\Models\ScheduleBlock;
use App\Models\Screen;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * A screen's schedule: time blocks that swap in another playlist, another brightness,
 * or both. Blocks on the same screen can't overlap.
 */
final class ScheduleService
{
    /**
     * Add a block, or change one when `$block` is given.
     *
     * @param  array{days: list<int>, starts_at: string, ends_at: string, brightness: int|null}  $attributes
     *
     * @throws ValidationException when the playlist is someone else's, the block changes
     *                             nothing, or it overlaps another of the screen's blocks.
     */
    public function save(Screen $screen, ?ScheduleBlock $block, array $attributes, ?Playlist $playlist): ScheduleBlock
    {
        if ($playlist !== null && $playlist->user_id !== $screen->user_id) {
            throw ValidationException::withMessages([
                'playlist_id' => 'The playlist must belong to the same account as the screen.',
            ]);
        }

        if ($playlist === null && $attributes['brightness'] === null) {
            throw ValidationException::withMessages([
                'playlist_id' => 'Choose a playlist, a brightness, or both.',
            ]);
        }

        $days = array_values(array_unique(array_map(intval(...), $attributes['days'])));
        sort($days);

        $block ??= new ScheduleBlock;
        $block->fill([...$attributes, 'days' => $days]);
        $block->playlist()->associate($playlist);
        $block->screen()->associate($screen);

        $clash = $screen->scheduleBlocks()
            ->when($block->exists, fn (Builder $query) => $query->whereKeyNot($block->getKey()))
            ->get()
            ->first(fn (ScheduleBlock $other): bool => $block->overlaps($other));

        if ($clash !== null) {
            throw ValidationException::withMessages([
                'starts_at' => "This overlaps another block ({$clash->starts_at}–{$clash->ends_at}). Change the days or times.",
            ]);
        }

        $block->save();

        return $block;
    }

    public function delete(ScheduleBlock $block): void
    {
        $block->delete();
    }

    /**
     * The playlist and brightness the screen shows at `$now`, in the screen's time zone.
     */
    public function now(Screen $screen, CarbonInterface $now): ScreenNow
    {
        $local = $now->copy()->setTimezone($screen->timezone);
        $minute = ($local->isoWeekday() - 1) * ScheduleBlock::MINUTES_PER_DAY + $local->hour * 60 + $local->minute;

        $block = $screen->scheduleBlocks()
            ->with('playlist')
            ->get()
            ->first(fn (ScheduleBlock $candidate): bool => $candidate->coversMinuteOfWeek($minute));

        return new ScreenNow(
            playlist: $block?->playlist ?? $screen->playlist,
            brightness: $block?->brightness ?? $screen->brightness,
            block: $block,
        );
    }
}
