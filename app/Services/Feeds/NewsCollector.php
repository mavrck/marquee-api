<?php

declare(strict_types=1);

namespace App\Services\Feeds;

use App\Models\NewsItem;
use App\Models\NewsSource;
use App\Support\DisplayFormat;
use App\Support\Http\FetchFailedException;
use App\Support\Http\SafeHttpClient;
use App\Support\Http\UnsafeUrlException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads news sources' feeds into the news_items table, so the device API never waits on
 * a feed. `news:collect` queues a CollectNewsSource job per source every ten minutes.
 *
 * - Conditional requests (ETag / If-Modified-Since): an unchanged feed answers 304.
 * - A failing feed records its error and is retried less often, up to once an hour.
 * - Only the newest KEEP_PER_SOURCE items per source are kept.
 */
final class NewsCollector
{
    public const int KEEP_PER_SOURCE = 100;

    private const string ACCEPT = 'application/rss+xml, application/atom+xml, application/feed+json, application/xml;q=0.9, */*;q=0.5';

    public function __construct(
        private readonly SafeHttpClient $http,
        private readonly FeedReader $reader,
    ) {}

    /**
     * Sources whose next fetch is due.
     *
     * @return Collection<int, NewsSource>
     */
    public function due(): Collection
    {
        $now = CarbonImmutable::now();

        return NewsSource::query()->get()->filter(fn (NewsSource $source): bool => $this->isDue($source, $now))->values();
    }

    public function isDue(NewsSource $source, ?CarbonImmutable $now = null): bool
    {
        if ($source->last_fetched_at === null) {
            return true;
        }

        $now ??= CarbonImmutable::now();

        // A healthy feed is refreshed on every scheduled run. The minute of slack keeps a
        // run that starts a few seconds early from skipping a source.
        $wait = $source->failure_count > 0
            ? min(60, 5 * 2 ** min($source->failure_count - 1, 4))
            : max(1, (int) config('marquee.news.refresh_minutes') - 1);

        return $source->last_fetched_at->addMinutes($wait)->lessThanOrEqualTo($now);
    }

    /**
     * Fetch one source now. Failures are also recorded on the source.
     */
    public function collect(NewsSource $source): CollectResult
    {
        $headers = ['Accept' => self::ACCEPT];

        if ($source->etag) {
            $headers['If-None-Match'] = $source->etag;
        }

        if ($source->last_modified) {
            $headers['If-Modified-Since'] = $source->last_modified;
        }

        try {
            $response = $this->http->get($source->feed_url, $headers);

            if ($response->notModified()) {
                $this->succeeded($source, $response->etag ?? $source->etag, $response->lastModified ?? $source->last_modified);

                return new CollectResult(0);
            }

            if (! $response->successful()) {
                throw new FetchFailedException("The feed answered with HTTP {$response->status}.");
            }

            $feed = $this->reader->parse($response->body)
                ?? throw new FetchFailedException('The response isn\'t a feed any more.');

            $added = $this->store($source, $feed);
            $this->succeeded($source, $response->etag, $response->lastModified);

            return new CollectResult($added);
        } catch (FetchFailedException|UnsafeUrlException $e) {
            $error = mb_substr($e->getMessage(), 0, 500);
            $source->forceFill([
                'last_fetched_at' => CarbonImmutable::now(),
                'last_error' => $error,
                'failure_count' => $source->failure_count + 1,
            ])->save();

            return new CollectResult(0, $error);
        }
    }

    /**
     * Keep a feed that was just fetched outside collection (to check it when a source is
     * added or its URL changes) and start the source's fetch status afresh.
     */
    public function storeFresh(NewsSource $source, FeedSnapshot $feed): void
    {
        $this->store($source, $feed);
        $this->succeeded($source, null, null);
    }

    /**
     * Save a feed's items: new stories are added, known ones keep their first-seen time.
     * Returns how many were new.
     */
    public function store(NewsSource $source, FeedSnapshot $feed): int
    {
        $now = CarbonImmutable::now();
        $rows = [];

        foreach ($feed->items as $item) {
            $title = DisplayFormat::ascii($item->title, 200);

            if ($title === '') {
                continue;
            }

            $guid = sha1($item->guid ?? $item->link ?? $item->title);
            $rows[$guid] = [
                'news_source_id' => $source->id,
                'guid' => $guid,
                'title' => $title,
                'link' => $item->link !== null ? mb_substr($item->link, 0, 2048) : null,
                'published_at' => $item->publishedAt?->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
                'first_seen_at' => $now->format('Y-m-d H:i:s'),
                'created_at' => $now->format('Y-m-d H:i:s'),
                'updated_at' => $now->format('Y-m-d H:i:s'),
            ];
        }

        return DB::transaction(function () use ($source, $rows): int {
            // Counted by guid, not by how many items there are afterwards: once a source
            // is at KEEP_PER_SOURCE, new stories replace old ones and the total stays put.
            $known = $rows === [] ? 0 : $source->items()->whereIn('guid', array_keys($rows))->count();

            if ($rows !== []) {
                // first_seen_at isn't in the update list, so known stories keep theirs.
                NewsItem::query()->upsert(array_values($rows), ['news_source_id', 'guid'], ['title', 'link', 'published_at', 'updated_at']);
            }

            $keep = $source->items()->limit(self::KEEP_PER_SOURCE)->pluck('id');
            $source->items()->getQuery()->whereNotIn('id', $keep)->delete();

            return count($rows) - $known;
        });
    }

    private function succeeded(NewsSource $source, ?string $etag, ?string $lastModified): void
    {
        $now = CarbonImmutable::now();

        $source->forceFill([
            'etag' => $etag !== null ? mb_substr($etag, 0, 255) : null,
            'last_modified' => $lastModified !== null ? mb_substr($lastModified, 0, 255) : null,
            'last_fetched_at' => $now,
            'last_succeeded_at' => $now,
            'last_error' => null,
            'failure_count' => 0,
        ])->save();
    }
}
