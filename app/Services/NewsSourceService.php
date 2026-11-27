<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\NewsSource;
use App\Models\Slide;
use App\Models\User;
use App\Services\Feeds\FeedLookup;
use App\Services\Feeds\FeedLookupException;
use App\Services\Feeds\FeedLookupService;
use App\Services\Feeds\NewsCollector;
use App\Services\Logos\NewsSourceLogos;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class NewsSourceService
{
    public function __construct(
        private readonly FeedLookupService $feeds,
        private readonly NewsCollector $collector,
        private readonly NewsSourceLogos $logos,
    ) {}

    /**
     * Add a feed. The URL is fetched and parsed first; a page that links to a feed is
     * replaced by that feed's URL. The name defaults to the feed's title.
     *
     * @param  array{feed_url: string, name?: string|null, accent_color: string}  $data
     *
     * @throws ValidationException
     */
    public function create(User $owner, array $data): NewsSource
    {
        $lookup = $this->lookupOrFail($data['feed_url']);

        $source = $owner->newsSources()->create([
            ...$this->feedAttributes($lookup),
            'name' => $this->nameFor($data['name'] ?? null, $lookup),
            'accent_color' => strtoupper($data['accent_color']),
        ]);

        // The feed was just read to check it: keep its headlines rather than waiting
        // for the next scheduled collection.
        $this->startCollecting($source, $lookup);

        // Look for a logo (the feed's image, then the website's icon); the user can
        // upload their own in the web UI.
        $this->logos->findAutomatically($source, $lookup->feed->imageUrl);

        return $source;
    }

    /**
     * Update a feed. If the URL changed, the new one is checked the same way as on create.
     *
     * @param  array{feed_url: string, name?: string|null, accent_color: string}  $data
     *
     * @throws ValidationException
     */
    public function update(NewsSource $source, array $data): NewsSource
    {
        $attributes = ['accent_color' => strtoupper($data['accent_color'])];
        $lookup = null;

        if (trim($data['feed_url']) !== $source->feed_url) {
            $lookup = $this->lookupOrFail($data['feed_url']);
            $attributes = [...$attributes, ...$this->feedAttributes($lookup)];
        }

        $name = trim((string) ($data['name'] ?? ''));
        $attributes['name'] = $name !== '' ? $name : ($lookup ? $this->nameFor(null, $lookup) : $source->name);

        $source->update($attributes);

        if ($lookup !== null) {
            // A different feed: forget the old one's headlines and validators.
            $source->items()->getQuery()->delete();
            $this->startCollecting($source, $lookup);
        }

        return $source;
    }

    /**
     * @throws ValidationException when news slides still use the source.
     */
    public function delete(NewsSource $source): void
    {
        $slides = $this->slidesUsing($source);

        if ($slides->isNotEmpty()) {
            throw ValidationException::withMessages([
                'news_source' => 'Remove this source from these slides first: '.$slides->pluck('name')->join(', ', ' and ').'.',
            ]);
        }

        $source->delete();
    }

    /**
     * The owner's news slides that include this source.
     *
     * @return Collection<int, Slide>
     */
    public function slidesUsing(NewsSource $source): Collection
    {
        return Slide::query()
            ->where('user_id', $source->user_id)
            ->where('template', 'news.headlines')
            ->whereJsonContains('settings->news_source_ids', $source->id)
            ->orderBy('name')
            ->get();
    }

    /**
     * Fetch the feed now, outside the schedule (the "Refresh now" button).
     */
    public function refresh(NewsSource $source): int
    {
        return $this->collector->collect($source);
    }

    private function startCollecting(NewsSource $source, FeedLookup $lookup): void
    {
        $this->collector->store($source, $lookup->feed);
        $source->forceFill([
            'etag' => null,
            'last_modified' => null,
            'last_fetched_at' => now(),
            'last_succeeded_at' => now(),
            'last_error' => null,
            'failure_count' => 0,
        ])->save();
    }

    /**
     * @throws ValidationException
     */
    private function lookupOrFail(string $url): FeedLookup
    {
        try {
            return $this->feeds->lookup($url);
        } catch (FeedLookupException $e) {
            throw ValidationException::withMessages(['feed_url' => $e->getMessage()]);
        }
    }

    /**
     * @return array<string, string|null>
     */
    private function feedAttributes(FeedLookup $lookup): array
    {
        return [
            'feed_url' => $lookup->feedUrl,
            'site_url' => $lookup->feed->siteUrl,
            'description' => $lookup->feed->description ? Str::limit($lookup->feed->description, 1000, '…') : null,
        ];
    }

    private function nameFor(?string $name, FeedLookup $lookup): string
    {
        $name = trim((string) $name);

        if ($name !== '') {
            return $name;
        }

        return Str::limit($lookup->feed->title ?? parse_url($lookup->feedUrl, PHP_URL_HOST) ?? 'News feed', 255, '');
    }
}
