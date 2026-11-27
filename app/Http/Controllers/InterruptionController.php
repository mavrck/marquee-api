<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\InterruptionLevel;
use App\Enums\InterruptionSource;
use App\Http\Requests\InterruptionRequest;
use App\Models\CalendarSource;
use App\Models\Interruption;
use App\Models\Screen;
use App\Models\WeatherAlertSource;
use App\Services\InterruptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Interruptions: messages people send, plus the ones weather and calendar sources make.
 */
final class InterruptionController extends Controller
{
    /**
     * Ended interruptions listed on the index page.
     */
    private const int RECENTLY_ENDED = 20;

    public function __construct(
        private readonly InterruptionService $interruptions,
    ) {}

    public function index(Request $request): Response
    {
        $now = now();
        $all = $request->user()->interruptions()->with('screens')->orderBy('starts_at')->get();

        return Inertia::render('Interruptions/Index', [
            'now' => $all->filter(fn (Interruption $i): bool => $i->starts_at->lessThanOrEqualTo($now) && $i->expires_at->greaterThan($now))
                ->map(fn (Interruption $i): array => $this->present($i))->values(),
            'scheduled' => $all->filter(fn (Interruption $i): bool => $i->starts_at->greaterThan($now))
                ->map(fn (Interruption $i): array => $this->present($i))->values(),
            'ended' => $all->filter(fn (Interruption $i): bool => $i->expires_at->lessThanOrEqualTo($now))
                ->sortByDesc('expires_at')->take(self::RECENTLY_ENDED)
                ->map(fn (Interruption $i): array => $this->present($i))->values(),
            'calendarSources' => $request->user()->calendarSources()->with('screens')->orderBy('name')->get()
                ->map(fn (CalendarSource $source): array => CalendarSourceController::present($source)),
            'weatherSources' => $request->user()->weatherAlertSources()->with('screens')->orderBy('name')->get()
                ->map(fn (WeatherAlertSource $source): array => WeatherAlertSourceController::present($source)),
        ]);
    }

    public function create(Request $request): Response
    {
        $screen = $request->user()->screens()->findBySqid((string) $request->query('screen', ''));

        return Inertia::render('Interruptions/Create', [
            ...$this->formOptions($request),
            'preselectedScreenId' => $screen?->sqid,
        ]);
    }

    public function store(InterruptionRequest $request): RedirectResponse
    {
        $interruption = $this->interruptions->create($request->user(), $request->interruptionAttributes(), $request->screens());

        return to_route('interruptions.index')->with('success', "Sent \"{$interruption->title}\".");
    }

    public function edit(Request $request, Interruption $interruption): Response|RedirectResponse
    {
        $this->authorize('update', $interruption);

        if ($interruption->source !== InterruptionSource::Manual) {
            return to_route('interruptions.index')->with('success', 'Interruptions from weather and calendar sources update themselves.');
        }

        return Inertia::render('Interruptions/Edit', [
            ...$this->formOptions($request),
            'interruption' => $this->present($interruption->load('screens')),
        ]);
    }

    public function update(InterruptionRequest $request, Interruption $interruption): RedirectResponse
    {
        $this->interruptions->update($interruption, $request->interruptionAttributes(), $request->screens());

        return to_route('interruptions.index')->with('success', "Saved \"{$interruption->title}\".");
    }

    /**
     * End it now, keeping it in the list of ended ones.
     */
    public function clear(Interruption $interruption): RedirectResponse
    {
        $this->authorize('update', $interruption);

        $this->interruptions->clear($interruption);

        return back()->with('success', "Cleared \"{$interruption->title}\".");
    }

    public function destroy(Interruption $interruption): RedirectResponse
    {
        $this->authorize('delete', $interruption);

        $this->interruptions->delete($interruption);

        return back()->with('success', "Deleted \"{$interruption->title}\".");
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
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Interruption $interruption): array
    {
        return [
            'id' => $interruption->sqid,
            'source' => $interruption->source->value,
            'level' => $interruption->level->value,
            'color' => $interruption->level->color(),
            'title' => $interruption->title,
            'message' => $interruption->message,
            'duration_s' => $interruption->duration_s,
            'repeat_every_s' => $interruption->repeat_every_s,
            'starts_at' => $interruption->starts_at->toIso8601String(),
            'expires_at' => $interruption->expires_at->toIso8601String(),
            'all_screens' => $interruption->all_screens,
            'screens' => $interruption->screens->sortBy('name')->values()->map(fn (Screen $screen): array => ['id' => $screen->sqid, 'name' => $screen->name]),
        ];
    }
}
