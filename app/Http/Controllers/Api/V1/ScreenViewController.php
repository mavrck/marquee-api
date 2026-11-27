<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\JsonApiExceptionRenderer;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\PlaylistItem;
use App\Services\ScheduleService;
use App\SlideData\SlideDataProvider;
use App\SlideData\SlideDataUnavailable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * One slide's content for one showing. See docs/api.md#view-data.
 */
final class ScreenViewController extends Controller
{
    public function __invoke(Request $request, ScheduleService $schedule, string $item): JsonResponse
    {
        /** @var Device $device */
        $device = $request->user();
        $screen = $device->screen;

        // Only items in the playlist this screen is showing right now, after its schedule.
        $playlist = $schedule->now($screen, now())->playlist;
        $playlistItem = $playlist === null
            ? null
            : PlaylistItem::query()->whereBelongsTo($playlist)->with(['slide', 'playlist'])->findBySqid($item);

        if ($playlistItem === null) {
            throw new NotFoundHttpException('This item isn\'t in the screen\'s playlist. Fetch the playlist again.');
        }

        $template = $playlistItem->slide->templateDefinition();
        /** @var SlideDataProvider $provider */
        $provider = app($template->dataProvider());

        try {
            $content = $provider->content($playlistItem, $screen);
        } catch (SlideDataUnavailable $e) {
            throw new HttpException(503, $e->getMessage(), $e);
        }

        return new JsonResponse([
            'data' => [
                'type' => 'views',
                'id' => $playlistItem->sqid,
                'attributes' => [
                    'template' => $template->key(),
                    'template_version' => $playlistItem->slide->template_version,
                    'status' => $content->stale ? 'stale' : 'ok',
                    'generated_at' => now()->getTimestamp(),
                    'data_as_of' => $content->dataAsOf->getTimestamp(),
                    'content' => $content->content,
                ],
                'links' => ['self' => $request->getPathInfo()],
            ],
        ], 200, ['Content-Type' => JsonApiExceptionRenderer::CONTENT_TYPE]);
    }
}
