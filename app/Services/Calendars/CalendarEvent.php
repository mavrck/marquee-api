<?php

declare(strict_types=1);

namespace App\Services\Calendars;

use Carbon\CarbonImmutable;

/**
 * One occurrence of a calendar event with a start time (repeating events give one per
 * occurrence).
 */
final readonly class CalendarEvent
{
    public function __construct(
        public string $uid,
        public string $title,
        public ?string $location,
        public CarbonImmutable $startsAt,
    ) {}

    /**
     * Unique per occurrence: repeats share a UID but not a start.
     */
    public function occurrenceId(): string
    {
        return "{$this->uid}@{$this->startsAt->getTimestamp()}";
    }
}
