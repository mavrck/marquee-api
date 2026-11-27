<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ScreenRequest;
use App\Models\Device;
use App\Models\Interruption;
use App\Models\Playlist;
use App\Models\ScheduleBlock;
use App\Models\Screen;
use App\Models\User;
use App\Services\ScheduleService;
use App\Services\ScreenService;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

final class ScreenController extends Controller
{
    public function __construct(
        private readonly ScreenService $screens,
        private readonly ScheduleService $schedule,
    ) {}

    public function index(Request $request): Response
    {
        $screens = $request->user()
            ->screens()
            ->with('playlist:id,name')
            ->withCount('devices')
            ->orderBy('name')
            ->get()
            ->map(fn (Screen $screen): array => [
                'id' => $screen->sqid,
                'name' => $screen->name,
                'width_px' => $screen->width_px,
                'height_px' => $screen->height_px,
                'playlist_name' => $screen->playlist?->name,
                'device_count' => $screen->devices_count,
            ]);

        return Inertia::render('Screens/Index', ['screens' => $screens]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Screens/Create', $this->formOptions($request->user()));
    }

    public function store(ScreenRequest $request): RedirectResponse
    {
        $screen = $this->screens->createWithSettings($request->user(), $request->screenAttributes(), $request->playlist());

        return to_route('screens.edit', $screen)->with('success', "Added \"{$screen->name}\". Now add the device that shows it.");
    }

    public function edit(Request $request, Screen $screen): Response
    {
        $this->authorize('update', $screen);

        $screen->load(['playlist', 'devices.tokens', 'scheduleBlocks.playlist']);
        $activeBlock = $this->schedule->now($screen, now())->block;

        return Inertia::render('Screens/Edit', [
            ...$this->formOptions($request->user()),
            'screen' => [
                'id' => $screen->sqid,
                'name' => $screen->name,
                'width_px' => $screen->width_px,
                'height_px' => $screen->height_px,
                'timezone' => $screen->timezone,
                'brightness' => $screen->brightness,
                'clock_24h' => $screen->clock_24h,
                'allow_interruptions' => $screen->allow_interruptions,
                'playlist_id' => $screen->playlist?->sqid,
            ],
            'devices' => $screen->devices->sortBy('name')->values()->map(fn (Device $device): array => [
                'id' => $device->sqid,
                'name' => $device->name,
                'token_issued_at' => $device->tokens->max('created_at')?->toIso8601String(),
            ]),
            // What would show here now, even while the screen doesn't allow interruptions.
            'interruptions' => Interruption::query()->forScreen($screen)->activeAt(now())->orderBy('expires_at')->get()->map(fn (Interruption $interruption): array => [
                'id' => $interruption->sqid,
                'source' => $interruption->source->value,
                'level' => $interruption->level->value,
                'color' => $interruption->level->color(),
                'title' => $interruption->title,
                'expires_at' => $interruption->expires_at->toIso8601String(),
            ]),
            'schedule' => $screen->scheduleBlocks
                ->sortBy(fn (ScheduleBlock $block): array => [$block->days[0], $block->starts_at])
                ->values()
                ->map(fn (ScheduleBlock $block): array => [
                    'id' => $block->sqid,
                    'days' => $block->days,
                    'starts_at' => $block->starts_at,
                    'ends_at' => $block->ends_at,
                    'playlist_id' => $block->playlist?->sqid,
                    'brightness' => $block->brightness,
                    'active' => $activeBlock?->is($block) ?? false,
                ]),
        ]);
    }

    public function update(ScreenRequest $request, Screen $screen): RedirectResponse
    {
        $this->screens->update($screen, $request->screenAttributes(), $request->playlist());

        return to_route('screens.edit', $screen)->with('success', "Saved \"{$screen->name}\".");
    }

    public function destroy(Screen $screen): RedirectResponse
    {
        $this->authorize('delete', $screen);

        $this->screens->delete($screen);

        return to_route('screens.index')->with('success', "Deleted \"{$screen->name}\".");
    }

    /**
     * Choices for the screen form.
     *
     * @return array<string, mixed>
     */
    private function formOptions(User $user): array
    {
        return [
            'timezones' => $this->timezones(),
            'playlists' => $user->playlists()
                ->orderBy('name')
                ->get()
                ->map(fn (Playlist $playlist): array => [
                    'id' => $playlist->sqid,
                    'name' => $playlist->name,
                ]),
        ];
    }

    /**
     * IANA time zones grouped by region, in FormKit's option-group format.
     *
     * @return list<array{group: string, options: list<array{value: string, label: string}>}>
     */
    private function timezones(): array
    {
        return collect(DateTimeZone::listIdentifiers())
            ->groupBy(fn (string $zone): string => str_contains($zone, '/') ? strstr($zone, '/', true) : 'Other')
            ->map(fn (Collection $zones, string $region): array => [
                'group' => $region,
                'options' => $zones->map(fn (string $zone): array => [
                    'value' => $zone,
                    'label' => str_replace(['/', '_'], [' / ', ' '], str_contains($zone, '/') ? substr($zone, strlen($region) + 1) : $zone),
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }
}
