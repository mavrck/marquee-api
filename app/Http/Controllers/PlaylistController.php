<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StorePlaylistRequest;
use App\Http\Requests\UpdatePlaylistRequest;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Models\Slide;
use App\Services\PlaylistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PlaylistController extends Controller
{
    /**
     * Duration offered for a slide added in the editor.
     */
    private const int DEFAULT_DURATION_S = 30;

    public function __construct(
        private readonly PlaylistService $playlists,
    ) {}

    public function index(Request $request): Response
    {
        $playlists = $request->user()->playlists()
            ->withCount('items')
            ->withSum('items', 'duration_s')
            ->with('screens:id,playlist_id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Playlist $playlist): array => [
                'id' => $playlist->sqid,
                'name' => $playlist->name,
                'item_count' => $playlist->items_count,
                'total_duration_s' => (int) $playlist->items_sum_duration_s,
                'screens' => $playlist->screens->pluck('name')->sort()->values(),
            ]);

        return Inertia::render('Playlists/Index', ['playlists' => $playlists]);
    }

    /**
     * Create an empty playlist and go straight to its editor.
     */
    public function store(StorePlaylistRequest $request): RedirectResponse
    {
        $playlist = $this->playlists->create($request->user(), $request->validated('name'));

        return to_route('playlists.edit', $playlist)->with('success', "Created \"{$playlist->name}\". Add some slides.");
    }

    public function edit(Request $request, Playlist $playlist): Response
    {
        $this->authorize('update', $playlist);

        $playlist->load(['items.slide', 'screens']);

        return Inertia::render('Playlists/Edit', [
            'playlist' => [
                'id' => $playlist->sqid,
                'name' => $playlist->name,
                'screens' => $playlist->screens->map(fn (Screen $screen): array => [
                    'name' => $screen->name,
                    'size' => "{$screen->width_px} × {$screen->height_px}",
                ]),
                'items' => $playlist->items->map(fn (PlaylistItem $item): array => [
                    'id' => $item->sqid,
                    'slide_id' => $item->slide->sqid,
                    'duration_s' => $item->duration_s,
                ]),
            ],
            'slides' => $request->user()->slides()
                ->orderBy('name')
                ->get()
                ->map(fn (Slide $slide): array => [
                    'id' => $slide->sqid,
                    'name' => $slide->name,
                    'template_name' => $slide->templateDefinition()->name(),
                    'summary' => $slide->templateDefinition()->summary($slide->settings),
                    'unavailable_reason' => $this->unavailableReason($playlist, $slide),
                ]),
            'defaultDurationS' => self::DEFAULT_DURATION_S,
            'durationLimits' => ['min' => PlaylistService::MIN_DURATION_S, 'max' => PlaylistService::MAX_DURATION_S],
        ]);
    }

    public function update(UpdatePlaylistRequest $request, Playlist $playlist): RedirectResponse
    {
        $this->playlists->update($playlist, $request->validated('name'), $request->validated('items'));

        return to_route('playlists.edit', $playlist)->with('success', "Saved \"{$playlist->name}\".");
    }

    public function destroy(Playlist $playlist): RedirectResponse
    {
        $this->authorize('delete', $playlist);

        $this->playlists->delete($playlist);

        return to_route('playlists.index')->with('success', "Deleted \"{$playlist->name}\".");
    }

    /**
     * Why a slide can't be added to this playlist, or null if it can.
     */
    private function unavailableReason(Playlist $playlist, Slide $slide): ?string
    {
        $screen = $this->playlists->screensThatCannotShow($playlist, $slide)->first();

        return $screen === null
            ? null
            : "Can't be shown on {$screen->name} ({$screen->width_px} × {$screen->height_px})";
    }
}
