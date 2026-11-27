<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InterruptionLevel;
use App\Enums\InterruptionSource;
use App\Models\CalendarSource;
use App\Models\Interruption;
use App\Models\Screen;
use App\Models\User;
use App\Services\Calendars\CalendarEvent;
use App\Services\Calendars\CalendarReader;
use App\Services\Calendars\CalendarUnavailable;
use App\Support\DisplayFormat;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Calendar sources, and keeping their interruptions in step with the calendar: each
 * event interrupts from `lead_minutes` before it starts until it starts.
 * `calendars:sync` reads every calendar every five minutes.
 */
final class CalendarService
{
    /**
     * How far ahead events become (scheduled) interruptions.
     */
    private const int LOOKAHEAD_HOURS = 24;

    private const int DURATION_S = 15;

    public function __construct(
        private readonly CalendarReader $reader,
    ) {}

    /**
     * Add a calendar after checking it can be read.
     *
     * @param  array{name: string, ics_url: string, timezone: string, lead_minutes: int, level: InterruptionLevel, all_screens: bool}  $attributes
     * @param  Collection<int, Screen>  $screens  Used when not on all screens.
     *
     * @throws ValidationException when the calendar can't be read, or the screens are wrong.
     */
    public function create(User $owner, array $attributes, Collection $screens): CalendarSource
    {
        return $this->save($owner->calendarSources()->make(), $attributes, $screens);
    }

    /**
     * @param  array{name: string, ics_url: string, timezone: string, lead_minutes: int, level: InterruptionLevel, all_screens: bool}  $attributes
     * @param  Collection<int, Screen>  $screens
     *
     * @throws ValidationException
     */
    public function update(CalendarSource $source, array $attributes, Collection $screens): CalendarSource
    {
        return $this->save($source, $attributes, $screens);
    }

    /**
     * Delete the source (it can be restored for 30 days) and the interruptions it made,
     * so its events stop at once.
     */
    public function delete(CalendarSource $source): void
    {
        DB::transaction(function () use ($source): void {
            $source->interruptions()->delete();
            $source->delete();
        });
    }

    /**
     * Bring a deleted calendar back and read it again. A failed read is recorded on the
     * source; the five-minute sync tries again.
     */
    public function restore(CalendarSource $source): void
    {
        $source->restore();

        try {
            $this->sync($source);
        } catch (CalendarUnavailable) {
            // Recorded on the source by sync().
        }
    }

    /**
     * @return array{sources: int, failed: int}
     */
    public function syncAll(): array
    {
        $sources = CalendarSource::query()->get();
        $failed = 0;

        foreach ($sources as $source) {
            try {
                $this->sync($source);
            } catch (CalendarUnavailable) {
                $failed++;
            }
        }

        return ['sources' => $sources->count(), 'failed' => $failed];
    }

    /**
     * Read one calendar now and apply it. A calendar that can't be read keeps what's
     * already scheduled and records the error.
     *
     * @throws CalendarUnavailable
     */
    public function sync(CalendarSource $source): void
    {
        $now = CarbonImmutable::now();

        try {
            $events = $this->reader->upcoming($source->ics_url, $now, $now->addHours(self::LOOKAHEAD_HOURS), $source->timezone);
        } catch (CalendarUnavailable $e) {
            $source->forceFill(['last_checked_at' => $now, 'last_error' => mb_substr($e->getMessage(), 0, 500)])->save();

            throw $e;
        }

        $this->apply($source, $events);
    }

    /**
     * Make the source's interruptions match the upcoming events: add new ones, update
     * changed ones, and end ones whose event was removed. A cleared one isn't brought back.
     *
     * @param  list<CalendarEvent>  $events
     */
    public function apply(CalendarSource $source, array $events): void
    {
        $now = CarbonImmutable::now();

        DB::transaction(function () use ($source, $events, $now): void {
            /** @var Collection<string, Interruption> $existing */
            $existing = $source->interruptions()->get()->keyBy('external_id');
            $screenIds = $source->all_screens ? [] : $source->screens()->pluck('screens.id')->all();
            $current = [];

            foreach ($events as $event) {
                if ($event->startsAt->lessThanOrEqualTo($now)) {
                    continue;
                }

                $externalId = "{$source->sqid}:{$event->occurrenceId()}";
                $current[] = $externalId;
                $interruption = $existing->get($externalId);

                // Cleared before the event started: leave it cleared.
                if ($interruption !== null && $interruption->expires_at->lessThan($event->startsAt)) {
                    continue;
                }

                $interruption ??= $source->interruptions()->make([
                    'source' => InterruptionSource::Calendar,
                    'external_id' => $externalId,
                ]);
                $interruption->user_id = $source->user_id;
                $interruption->fill([
                    'level' => $source->level,
                    'all_screens' => $source->all_screens,
                    'title' => DisplayFormat::ascii($event->title, 32),
                    'message' => DisplayFormat::ascii($this->message($source, $event), 200),
                    'duration_s' => self::DURATION_S,
                    'repeat_every_s' => $this->repeatEvery($source),
                    'starts_at' => $event->startsAt->subMinutes($source->lead_minutes),
                    'expires_at' => $event->startsAt,
                ])->save();
                $interruption->screens()->sync($screenIds);
            }

            // Events moved or removed from the calendar.
            $source->interruptions()
                ->whereNotIn('external_id', $current)
                ->where('expires_at', '>', $now)
                ->update(['expires_at' => $now]);

            $source->forceFill(['last_checked_at' => $now, 'last_error' => null])->save();
        });
    }

    /**
     * "Starts at 3:00PM · Room 4B", in the source's time zone.
     */
    private function message(CalendarSource $source, CalendarEvent $event): string
    {
        $time = $event->startsAt->setTimezone($source->timezone)->format('g:iA');

        return $event->location === null ? "Starts at {$time}" : "Starts at {$time} · {$event->location}";
    }

    /**
     * About three showings in the lead time, at most once a minute.
     */
    private function repeatEvery(CalendarSource $source): int
    {
        return max(60, intdiv($source->lead_minutes * 60, 3));
    }

    /**
     * @param  array{name: string, ics_url: string, timezone: string, lead_minutes: int, level: InterruptionLevel, all_screens: bool}  $attributes
     * @param  Collection<int, Screen>  $screens
     *
     * @throws ValidationException
     */
    private function save(CalendarSource $source, array $attributes, Collection $screens): CalendarSource
    {
        if ($screens->contains(fn (Screen $screen): bool => $screen->user_id !== $source->user_id)) {
            throw ValidationException::withMessages(['screen_ids' => 'Choose from your own screens.']);
        }

        if (! $attributes['all_screens'] && $screens->isEmpty()) {
            throw ValidationException::withMessages(['screen_ids' => 'Choose at least one screen, or show events on all screens.']);
        }

        // Read it before saving, so a wrong link is caught straight away.
        $now = CarbonImmutable::now();

        try {
            $events = $this->reader->upcoming($attributes['ics_url'], $now, $now->addHours(self::LOOKAHEAD_HOURS), $attributes['timezone']);
        } catch (CalendarUnavailable $e) {
            throw ValidationException::withMessages(['ics_url' => $e->getMessage()]);
        }

        DB::transaction(function () use ($source, $attributes, $screens): void {
            $source->fill($attributes)->save();
            $source->screens()->sync($attributes['all_screens'] ? [] : $screens->modelKeys());
        });

        $this->apply($source, $events);

        return $source;
    }
}
