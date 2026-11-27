<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ScreenRequest;
use App\Models\Device;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Models\User;
use App\Services\ScreenService;
use App\Templates\Template;
use App\Templates\TemplateRegistry;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ScreenController extends Controller
{
    public function __construct(
        private readonly ScreenService $screens,
        private readonly TemplateRegistry $templates,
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

        $screen->load(['playlist', 'devices.tokens']);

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
                'playlist_id' => $screen->playlist?->sqid,
            ],
            'devices' => $screen->devices->sortBy('name')->values()->map(fn (Device $device): array => [
                'id' => $device->sqid,
                'name' => $device->name,
                'token_issued_at' => $device->tokens->max('created_at')?->toIso8601String(),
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
            'sizePresets' => $this->sizePresets(),
            'timezones' => $this->timezones(),
            'playlists' => $user->playlists()
                ->with('items.slide')
                ->orderBy('name')
                ->get()
                ->map(fn (Playlist $playlist): array => [
                    'id' => $playlist->sqid,
                    'name' => $playlist->name,
                    'sizes' => $this->sizesPlaylistSupports($playlist),
                ]),
        ];
    }

    /**
     * Every size at least one template supports, largest first.
     *
     * @return list<array{width: int, height: int}>
     */
    private function sizePresets(): array
    {
        $sizes = collect($this->templates->all())
            ->flatMap(fn (Template $template): array => $template->sizes())
            ->unique(fn (array $size): string => implode('x', $size))
            ->sortByDesc(fn (array $size): int => $size[0] * $size[1])
            ->map(fn (array $size): array => ['width' => $size[0], 'height' => $size[1]])
            ->values()
            ->all();

        return $sizes;
    }

    /**
     * Sizes every slide in the playlist supports, or null if it has no slides (fits any).
     *
     * @return list<array{width: int, height: int}>|null
     */
    private function sizesPlaylistSupports(Playlist $playlist): ?array
    {
        $templates = $playlist->items
            ->map(fn (PlaylistItem $item): Template => $item->slide->templateDefinition())
            ->unique(fn (Template $template): string => $template->key());

        if ($templates->isEmpty()) {
            return null;
        }

        $common = $templates->reduce(
            fn (?array $carry, Template $template): array => $carry === null
                ? $template->sizes()
                : array_values(array_filter($carry, fn (array $size): bool => in_array($size, $template->sizes(), true))),
        );

        return array_map(fn (array $size): array => ['width' => $size[0], 'height' => $size[1]], $common ?? []);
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
            ->map(fn ($zones, string $region): array => [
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
