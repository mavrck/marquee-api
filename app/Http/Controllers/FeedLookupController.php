<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\FeedLookupRequest;
use App\Services\Feeds\FeedItemSnapshot;
use App\Services\Feeds\FeedLookupException;
use App\Services\Feeds\FeedLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Checks a URL from the "Add news source" form and returns a preview of the feed.
 * Called with Inertia's useHttp, so it answers with JSON rather than a page.
 */
final class FeedLookupController extends Controller
{
    private const int PREVIEW_ITEMS = 5;

    public function __invoke(FeedLookupRequest $request, FeedLookupService $feeds): JsonResponse
    {
        try {
            $lookup = $feeds->lookup($request->validated('url'));
        } catch (FeedLookupException $e) {
            throw ValidationException::withMessages(['url' => $e->getMessage()]);
        }

        return new JsonResponse([
            'feed_url' => $lookup->feedUrl,
            'discovered' => $lookup->discovered,
            'format' => $lookup->feed->format,
            'title' => $lookup->feed->title,
            'site_url' => $lookup->feed->siteUrl,
            'description' => $lookup->feed->description,
            'items' => array_map(fn (FeedItemSnapshot $item): array => [
                'title' => $item->title,
                'link' => $item->link,
                'published_at' => $item->publishedAt?->format(DATE_ATOM),
            ], array_slice($lookup->feed->items, 0, self::PREVIEW_ITEMS)),
        ]);
    }
}
