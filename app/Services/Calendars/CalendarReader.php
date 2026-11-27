<?php

declare(strict_types=1);

namespace App\Services\Calendars;

use App\Support\Http\FetchFailedException;
use App\Support\Http\SafeHttpClient;
use App\Support\Http\UnsafeUrlException;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Component\VEvent;
use Sabre\VObject\Property\ICalendar\DateTime as DateTimeProperty;
use Sabre\VObject\Reader;
use Throwable;

/**
 * Reads ICS calendars (an iCalendar file at a URL) with sabre/vobject, which expands
 * repeating events and handles their time zones. Fetched through SafeHttpClient, since
 * the URL is one a user typed in.
 */
final class CalendarReader
{
    private const string ACCEPT = 'text/calendar, text/plain;q=0.8, */*;q=0.5';

    public function __construct(
        private readonly SafeHttpClient $http,
    ) {}

    /**
     * Events starting from `$from` up to `$until`, soonest first. All-day and cancelled
     * events are left out.
     *
     * @param  string  $timeZone  For "floating" times that don't name a zone.
     * @return list<CalendarEvent>
     *
     * @throws CalendarUnavailable
     */
    public function upcoming(string $url, CarbonImmutable $from, CarbonImmutable $until, string $timeZone): array
    {
        return $this->parse($this->fetch($url), $from, $until, $timeZone);
    }

    /**
     * @throws CalendarUnavailable
     */
    public function fetch(string $url): string
    {
        // Calendar apps share "webcal://" links; they're plain HTTPS.
        $url = (string) preg_replace('#^webcals?://#i', 'https://', trim($url));

        try {
            $response = $this->http->get($url, ['Accept' => self::ACCEPT], (int) config('marquee.calendars.max_bytes'));
        } catch (FetchFailedException|UnsafeUrlException $e) {
            throw new CalendarUnavailable($e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            throw new CalendarUnavailable("The calendar answered with HTTP {$response->status}.");
        }

        if (! str_contains($response->body, 'BEGIN:VCALENDAR')) {
            throw new CalendarUnavailable('That link isn\'t an ICS calendar. Use the calendar\'s "secret address in iCal format" or "ICS" link.');
        }

        return $response->body;
    }

    /**
     * @return list<CalendarEvent>
     *
     * @throws CalendarUnavailable
     */
    public function parse(string $ics, CarbonImmutable $from, CarbonImmutable $until, string $timeZone): array
    {
        try {
            $calendar = Reader::read($ics, Reader::OPTION_FORGIVING);

            if (! $calendar instanceof VCalendar) {
                throw new CalendarUnavailable('That isn\'t an ICS calendar.');
            }

            $expanded = $calendar->expand($from, $until, new DateTimeZone($timeZone));
        } catch (CalendarUnavailable $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            throw new CalendarUnavailable('The calendar couldn\'t be read.', previous: $e);
        }

        $events = [];

        foreach ($expanded->select('VEVENT') as $event) {
            $occurrence = $event instanceof VEvent ? $this->event($event, $from) : null;

            if ($occurrence !== null && $occurrence->startsAt->lessThan($until)) {
                $events[] = $occurrence;
            }
        }

        usort($events, fn (CalendarEvent $a, CalendarEvent $b): int => $a->startsAt <=> $b->startsAt);

        return $events;
    }

    private function event(VEvent $event, CarbonImmutable $from): ?CalendarEvent
    {
        $start = $event->DTSTART;

        if (! $start instanceof DateTimeProperty || ! $start->hasTime()
            || strtoupper((string) ($event->STATUS ?? '')) === 'CANCELLED') {
            return null;
        }

        $startsAt = CarbonImmutable::instance($start->getDateTime())->utc();

        if ($startsAt->lessThan($from)) {
            return null;
        }

        $location = trim((string) ($event->LOCATION ?? ''));

        return new CalendarEvent(
            uid: (string) ($event->UID ?? sha1($event->serialize())),
            title: trim((string) ($event->SUMMARY ?? '')) ?: 'Event',
            location: $location === '' ? null : $location,
            startsAt: $startsAt,
        );
    }
}
