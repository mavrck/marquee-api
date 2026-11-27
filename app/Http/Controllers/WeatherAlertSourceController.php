<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\WeatherAlertLevel;
use App\Http\Requests\WeatherAlertSourceRequest;
use App\Models\Screen;
use App\Models\WeatherAlertSource;
use App\Services\WeatherAlertService;
use App\SlideData\Weather\WeatherAlertsUnavailable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Weather alert sources, listed on the Interruptions page.
 */
final class WeatherAlertSourceController extends Controller
{
    public function __construct(
        private readonly WeatherAlertService $alerts,
    ) {}

    public function create(Request $request): Response
    {
        return Inertia::render('WeatherAlertSources/Create', $this->formOptions($request));
    }

    public function store(WeatherAlertSourceRequest $request): RedirectResponse
    {
        $source = $this->alerts->create($request->user(), $request->sourceAttributes(), $request->screens());

        return to_route('interruptions.index')->with('success', "Added weather alerts for \"{$source->name}\".");
    }

    public function edit(Request $request, WeatherAlertSource $weatherAlertSource): Response
    {
        $this->authorize('update', $weatherAlertSource);

        return Inertia::render('WeatherAlertSources/Edit', [
            ...$this->formOptions($request),
            'source' => self::present($weatherAlertSource->load('screens')),
        ]);
    }

    public function update(WeatherAlertSourceRequest $request, WeatherAlertSource $weatherAlertSource): RedirectResponse
    {
        $this->alerts->update($weatherAlertSource, $request->sourceAttributes(), $request->screens());

        return to_route('interruptions.index')->with('success', "Saved \"{$weatherAlertSource->name}\".");
    }

    /**
     * Check the National Weather Service now instead of waiting up to five minutes.
     */
    public function refresh(WeatherAlertSource $weatherAlertSource): RedirectResponse
    {
        $this->authorize('update', $weatherAlertSource);

        try {
            $this->alerts->sync($weatherAlertSource);
        } catch (WeatherAlertsUnavailable $e) {
            return back()->withErrors(['weather' => "Couldn't check alerts: {$e->getMessage()}"]);
        }

        return back()->with('success', "Checked alerts for \"{$weatherAlertSource->name}\".");
    }

    public function destroy(WeatherAlertSource $weatherAlertSource): RedirectResponse
    {
        $this->authorize('delete', $weatherAlertSource);

        $this->alerts->delete($weatherAlertSource);

        return to_route('interruptions.index')->with('success', "Deleted \"{$weatherAlertSource->name}\" and its alerts. You can restore it from Recently deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(WeatherAlertSource $source): array
    {
        return [
            'id' => $source->sqid,
            'name' => $source->name,
            'location_name' => $source->location_name,
            'latitude' => $source->latitude,
            'longitude' => $source->longitude,
            'alert_level' => $source->alert_level->value,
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
            'alertLevels' => array_map(fn (WeatherAlertLevel $level): array => ['value' => $level->value, 'label' => $level->label()], WeatherAlertLevel::cases()),
        ];
    }
}
