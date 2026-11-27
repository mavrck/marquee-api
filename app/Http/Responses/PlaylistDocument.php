<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Exceptions\JsonApiExceptionRenderer;
use App\Http\Requests\Api\SupportedTemplates;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Services\ScreenNow;
use App\Support\TimezonePosix;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The JSON:API document a device fetches at the start of each loop: the playlist, with
 * the screen and the playlist items in `included`. See docs/api.md#playlist.
 *
 * The playlist and brightness are the ones the screen's schedule gives for this moment.
 *
 * The server's time isn't in the body (it would change the ETag on every request);
 * devices read the standard HTTP Date header instead.
 */
final readonly class PlaylistDocument implements Responsable
{
    /**
     * Version of this document's format.
     */
    public const int SCHEMA = 1;

    /**
     * How old a device's cached slide content may be before it skips the slide.
     */
    public const int MAX_STALE_S = 1800;

    public function __construct(
        private Screen $screen,
        private ScreenNow $now,
        private SupportedTemplates $supported,
        private TimezonePosix $timezones,
    ) {}

    public function toResponse($request): JsonResponse
    {
        return new JsonResponse($this->document($request), 200, ['Content-Type' => JsonApiExceptionRenderer::CONTENT_TYPE]);
    }

    /**
     * @return array<string, mixed>
     */
    private function document(Request $request): array
    {
        $self = ['self' => route('api.v1.screen.playlist', absolute: false)];
        $playlist = $this->now->playlist;

        if ($playlist === null) {
            return ['data' => null, 'links' => $self, 'meta' => ['reason' => 'This screen has no playlist yet.']];
        }

        $items = $playlist->items()->with('slide')->get()->filter(
            fn (PlaylistItem $item): bool => $this->supported->supports($item->slide->template, $item->slide->template_version),
        )->values();

        return [
            'data' => [
                'type' => 'playlists',
                'id' => $playlist->sqid,
                'attributes' => [
                    'schema' => self::SCHEMA,
                    'name' => $playlist->name,
                    'max_stale_s' => self::MAX_STALE_S,
                    'loop_s' => $items->sum('duration_s'),
                ],
                'relationships' => [
                    'screen' => ['data' => ['type' => 'screens', 'id' => $this->screen->sqid]],
                    'items' => ['data' => $items->map(fn (PlaylistItem $item): array => ['type' => 'playlist_items', 'id' => $item->sqid])->all()],
                ],
                'links' => $self,
            ],
            'included' => [
                $this->screenObject(),
                ...$items->map(fn (PlaylistItem $item): array => $this->itemObject($item))->all(),
            ],
            'links' => $self,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function screenObject(): array
    {
        return [
            'type' => 'screens',
            'id' => $this->screen->sqid,
            'attributes' => [
                'name' => $this->screen->name,
                'width_px' => $this->screen->width_px,
                'height_px' => $this->screen->height_px,
                'timezone' => $this->screen->timezone,
                'timezone_posix' => $this->timezones->for($this->screen->timezone),
                'brightness' => $this->now->brightness,
                'clock_24h' => $this->screen->clock_24h,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function itemObject(PlaylistItem $item): array
    {
        $template = $item->slide->templateDefinition();

        return [
            'type' => 'playlist_items',
            'id' => $item->sqid,
            'attributes' => [
                'template' => $template->key(),
                'template_version' => $item->slide->template_version,
                'duration_s' => $item->duration_s,
                'settings' => (object) array_intersect_key($item->slide->settings, array_flip($template->deviceSettings())),
            ],
            'links' => [
                'data' => route('api.v1.screen.views.show', $item, absolute: false),
            ],
        ];
    }
}
