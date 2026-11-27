<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\InterruptionLevel;
use App\Http\Requests\CalendarSourceRequest;
use App\Models\CalendarSource;
use App\Models\Screen;
use App\Services\Calendars\CalendarUnavailable;
use App\Services\CalendarService;
use App\Support\TimezoneOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Calendar sources, listed on the Interruptions page.
 */
final class CalendarSourceController extends Controller
{
    public function __construct(
        private readonly CalendarService $calendars,
    ) {}

    public function create(Request $request): Response
    {
        return Inertia::render('CalendarSources/Create', $this->formOptions($request));
    }

    public function store(CalendarSourceRequest $request): RedirectResponse
    {
        $source = $this->calendars->create($request->user(), $request->sourceAttributes(), $request->screens());

        return to_route('interruptions.index')->with('success', "Added the calendar \"{$source->name}\".");
    }

    public function edit(Request $request, CalendarSource $calendarSource): Response
    {
        $this->authorize('update', $calendarSource);

        return Inertia::render('CalendarSources/Edit', [
            ...$this->formOptions($request),
            'source' => self::present($calendarSource->load('screens')),
        ]);
    }

    public function update(CalendarSourceRequest $request, CalendarSource $calendarSource): RedirectResponse
    {
        $this->calendars->update($calendarSource, $request->sourceAttributes(), $request->screens());

        return to_route('interruptions.index')->with('success', "Saved \"{$calendarSource->name}\".");
    }

    /**
     * Read the calendar now instead of waiting up to five minutes.
     */
    public function refresh(CalendarSource $calendarSource): RedirectResponse
    {
        $this->authorize('update', $calendarSource);

        try {
            $this->calendars->sync($calendarSource);
        } catch (CalendarUnavailable $e) {
            return back()->withErrors(['calendar' => "Couldn't read \"{$calendarSource->name}\": {$e->getMessage()}"]);
        }

        return back()->with('success', "Read \"{$calendarSource->name}\".");
    }

    public function destroy(CalendarSource $calendarSource): RedirectResponse
    {
        $this->authorize('delete', $calendarSource);

        $this->calendars->delete($calendarSource);

        return to_route('interruptions.index')->with('success', "Deleted the calendar \"{$calendarSource->name}\". You can restore it from Recently deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(CalendarSource $source): array
    {
        return [
            'id' => $source->sqid,
            'name' => $source->name,
            'ics_url' => $source->ics_url,
            'timezone' => $source->timezone,
            'lead_minutes' => $source->lead_minutes,
            'level' => $source->level->value,
            'all_screens' => $source->all_screens,
            'screens' => $source->screens->sortBy('name')->values()->map(fn (Screen $screen): array => ['id' => $screen->sqid, 'name' => $screen->name]),
            'last_checked_at' => $source->last_checked_at?->toIso8601String(),
            'last_error' => $source->last_error,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Request $request): array
    {
        return [
            'screens' => $request->user()->screens()->orderBy('name')->get()->map(fn (Screen $screen): array => [
                'id' => $screen->sqid,
                'name' => $screen->name,
                'allow_interruptions' => $screen->allow_interruptions,
            ]),
            'levels' => array_map(fn (InterruptionLevel $level): array => [
                'value' => $level->value,
                'label' => $level->label(),
                'color' => $level->color(),
            ], InterruptionLevel::cases()),
            'timezones' => TimezoneOptions::grouped(),
        ];
    }
}
