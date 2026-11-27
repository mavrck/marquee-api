<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\ScheduleBlockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A recurring stretch of time when a screen shows a different playlist, a different
 * brightness, or both, such as "weekdays 22:00 to 06:30, brightness 10".
 *
 * Times are in the screen's time zone. A block that ends at or before it starts runs
 * past midnight, and `days` are the days it starts on. A screen's blocks never overlap,
 * so at any moment at most one applies (see ScheduleService).
 *
 * @property list<int> $days
 * @property string $starts_at "HH:MM"
 * @property string $ends_at "HH:MM"
 */
#[Fillable(['days', 'starts_at', 'ends_at', 'brightness'])]
final class ScheduleBlock extends Model
{
    /** @use HasFactory<ScheduleBlockFactory> */
    use HasFactory, HasPublicId;

    public const int MINUTES_PER_DAY = 1440;

    public const int MINUTES_PER_WEEK = 7 * self::MINUTES_PER_DAY;

    /**
     * Public ID prefix, as in "blk_k3j9mq".
     */
    protected string $sqidPrefix = 'blk';

    /**
     * @return BelongsTo<Screen, $this>
     */
    public function screen(): BelongsTo
    {
        return $this->belongsTo(Screen::class);
    }

    /**
     * @return BelongsTo<Playlist, $this>
     */
    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    /**
     * The minutes of the week the block covers, as half-open [start, end) ranges from
     * Monday 00:00. A range that would run past Sunday midnight is split in two.
     *
     * @return list<array{int, int}>
     */
    public function weekRanges(): array
    {
        $start = self::minuteOfDay($this->starts_at);
        $end = self::minuteOfDay($this->ends_at);
        $length = $end > $start ? $end - $start : self::MINUTES_PER_DAY - $start + $end;
        $ranges = [];

        foreach ($this->days as $day) {
            $from = ($day - 1) * self::MINUTES_PER_DAY + $start;
            $to = $from + $length;

            if ($to <= self::MINUTES_PER_WEEK) {
                $ranges[] = [$from, $to];
            } else {
                $ranges[] = [$from, self::MINUTES_PER_WEEK];
                $ranges[] = [0, $to - self::MINUTES_PER_WEEK];
            }
        }

        return $ranges;
    }

    public function coversMinuteOfWeek(int $minute): bool
    {
        foreach ($this->weekRanges() as [$from, $to]) {
            if ($minute >= $from && $minute < $to) {
                return true;
            }
        }

        return false;
    }

    public function overlaps(self $other): bool
    {
        foreach ($this->weekRanges() as [$from, $to]) {
            foreach ($other->weekRanges() as [$otherFrom, $otherTo]) {
                if ($from < $otherTo && $otherFrom < $to) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function minuteOfDay(string $time): int
    {
        [$hours, $minutes] = array_map(intval(...), explode(':', $time));

        return $hours * 60 + $minutes;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'days' => 'array',
            'brightness' => 'integer',
        ];
    }

    /**
     * Stored as TIME ("22:00:00"); used as "22:00".
     *
     * @return Attribute<string, string>
     */
    protected function startsAt(): Attribute
    {
        return Attribute::make(get: fn (string $value): string => substr($value, 0, 5));
    }

    /**
     * @return Attribute<string, string>
     */
    protected function endsAt(): Attribute
    {
        return Attribute::make(get: fn (string $value): string => substr($value, 0, 5));
    }
}
