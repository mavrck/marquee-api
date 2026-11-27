<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\Calendars\CalendarEvent;
use App\Services\Calendars\CalendarReader;
use App\Services\Calendars\CalendarUnavailable;
use Carbon\CarbonImmutable;
use Tests\TestCase;

final class CalendarReaderTest extends TestCase
{
    public function test_repeats_overrides_and_exceptions_are_expanded_in_order(): void
    {
        // Tuesday 1 December 2026 to Saturday 5 December, UTC.
        $events = app(CalendarReader::class)->parse(
            $this->fixture('calendars/team.ics'),
            CarbonImmutable::parse('2026-12-01 00:00:00', 'UTC'),
            CarbonImmutable::parse('2026-12-06 00:00:00', 'UTC'),
            'America/New_York',
        );

        $this->assertSame([
            ['Design review – Café', '2026-12-01 19:00'],
            ['Team standup (moved)', '2026-12-02 15:00'],
        ], array_map(fn (CalendarEvent $event): array => [$event->title, $event->startsAt->format('Y-m-d H:i')], $events),
            'Wednesday\'s standup moved to 10:00 EST (15:00 UTC); Friday\'s is excluded; cancelled and all-day events are left out.');
        $this->assertSame('standup@example.com@'.CarbonImmutable::parse('2026-12-02 15:00:00', 'UTC')->getTimestamp(), $events[1]->occurrenceId());
    }

    public function test_a_weekly_event_repeats_with_its_location(): void
    {
        $events = app(CalendarReader::class)->parse(
            $this->fixture('calendars/team.ics'),
            CarbonImmutable::parse('2026-12-07 00:00:00', 'UTC'),
            CarbonImmutable::parse('2026-12-08 00:00:00', 'UTC'),
            'America/New_York',
        );

        $this->assertCount(1, $events);
        $this->assertSame('Team standup', $events[0]->title);
        $this->assertSame('Room 4B', $events[0]->location);
        $this->assertSame('2026-12-07 14:30', $events[0]->startsAt->format('Y-m-d H:i'), '09:30 EST.');
    }

    public function test_something_that_is_not_a_calendar_is_refused(): void
    {
        $this->expectException(CalendarUnavailable::class);

        app(CalendarReader::class)->parse('<html>Not a calendar</html>', CarbonImmutable::now(), CarbonImmutable::now()->addDay(), 'UTC');
    }
}
