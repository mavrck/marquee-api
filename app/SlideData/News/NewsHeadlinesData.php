<?php

declare(strict_types=1);

namespace App\SlideData\News;

use App\Enums\NewsOrder;
use App\Enums\NewsRotation;
use App\Enums\NewsTimingMode;
use App\Models\NewsItem;
use App\Models\NewsSource;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Services\Logos\LogoConverter;
use App\SlideData\SlideContent;
use App\SlideData\SlideDataProvider;
use App\SlideData\SlideDataUnavailable;
use App\Support\DisplayFormat;
use Carbon\CarbonImmutable;

/**
 * Content for news.headlines: the headlines for one showing, each with how long it
 * stays up, adding up to exactly the playlist item's duration.
 * See docs/templates/news.headlines.md.
 *
 * "Continue where it left off" is worked out from the clock rather than stored per
 * device: the showing number is the current time divided by the playlist's loop
 * length. Every device on a screen therefore gets the same headlines at the same time.
 */
final class NewsHeadlinesData implements SlideDataProvider
{
    public function __construct(
        private readonly LogoConverter $logos,
    ) {}

    public function content(PlaylistItem $item, Screen $screen): SlideContent
    {
        $settings = $item->slide->settings;
        $sources = $this->sources($item, $settings['news_source_ids']);
        $lists = [];
        $fetchedAt = [];
        $stale = false;
        $cutoff = now()->subHours((int) $settings['max_age_h']);

        foreach ($sources as $source) {
            if ($source->last_succeeded_at === null) {
                continue;
            }

            // Collected by news:collect; dated by publication, or when first seen if the
            // feed gives no date.
            $lists[$source->id] = $source->items()
                ->whereRaw('COALESCE(published_at, first_seen_at) >= ?', [$cutoff])
                ->limit((int) $settings['max_per_source'])
                ->get()
                ->map(fn (NewsItem $newsItem): Headline => new Headline(
                    id: substr($newsItem->guid, 0, 10),
                    title: $newsItem->title,
                    publishedAt: $newsItem->published_at?->getTimestamp(),
                ))
                ->all();
            $fetchedAt[] = $source->last_succeeded_at;
            // Still showing what was collected, but the feed is currently failing.
            $stale = $stale || $source->failure_count > 0;
        }

        $ordered = $this->order($lists, NewsOrder::from($settings['order']));

        if ($ordered === []) {
            throw new SlideDataUnavailable('None of this slide\'s news sources have headlines right now.');
        }

        $reel = $this->fit($ordered, $settings, $item, $sources);

        return new SlideContent(
            content: [
                'sources' => $this->presentSources($sources, $reel),
                'headlines' => array_map(fn (array $entry): array => [
                    'id' => $entry['headline']->id,
                    'source' => $entry['source']->sqid,
                    'title' => $entry['headline']->title,
                    'published_at' => $entry['headline']->publishedAt,
                    'position' => ['index' => $entry['index'] + 1, 'total' => count($lists[$entry['source']->id])],
                    'display_s' => $entry['display_s'],
                ], $reel),
            ],
            dataAsOf: CarbonImmutable::instance(min($fetchedAt)),
            stale: $stale,
        );
    }

    /**
     * The slide's sources, in the order the slide lists them.
     *
     * @param  list<int>  $ids
     * @return list<NewsSource>
     */
    private function sources(PlaylistItem $item, array $ids): array
    {
        $found = NewsSource::query()->whereKey($ids)->where('user_id', $item->slide->user_id)->get()->keyBy('id');

        return array_values(array_filter(array_map(fn (int $id): ?NewsSource => $found->get($id), $ids)));
    }

    /**
     * All of one source then the next, or alternating between sources.
     *
     * @param  array<int, list<Headline>>  $lists  Keyed by source ID.
     * @return list<array{source_id: int, index: int, headline: Headline}>
     */
    private function order(array $lists, NewsOrder $order): array
    {
        $ordered = [];

        if ($order === NewsOrder::Interleave) {
            for ($i = 0; $i < max([0, ...array_map('count', $lists)]); $i++) {
                foreach ($lists as $sourceId => $headlines) {
                    if (isset($headlines[$i])) {
                        $ordered[] = ['source_id' => $sourceId, 'index' => $i, 'headline' => $headlines[$i]];
                    }
                }
            }

            return $ordered;
        }

        foreach ($lists as $sourceId => $headlines) {
            foreach ($headlines as $i => $headline) {
                $ordered[] = ['source_id' => $sourceId, 'index' => $i, 'headline' => $headline];
            }
        }

        return $ordered;
    }

    /**
     * Pick the headlines for this showing and give each its time, so the total is
     * exactly the item's duration.
     *
     * @param  list<array{source_id: int, index: int, headline: Headline}>  $ordered
     * @param  array<string, mixed>  $settings
     * @param  list<NewsSource>  $sources  The slide's sources, already loaded.
     * @return list<array{source: NewsSource, index: int, headline: Headline, display_s: int}>
     */
    private function fit(array $ordered, array $settings, PlaylistItem $item, array $sources): array
    {
        $budget = $item->duration_s;
        $count = count($ordered);
        $times = array_map(fn (array $entry): int => $this->timeFor($entry['headline'], $settings), $ordered);

        $start = 0;

        if (NewsRotation::from($settings['rotation']) === NewsRotation::Continue) {
            $perShowing = $this->countFitting($times, 0, $budget);
            $start = ($this->showingNumber($item) * $perShowing) % $count;
        }

        $picked = [];
        $used = 0;

        for ($n = 0; $n < $count; $n++) {
            $i = ($start + $n) % $count;

            if ($picked !== [] && $used + $times[$i] > $budget) {
                break;
            }

            $picked[] = $i;
            $used += $times[$i];
        }

        // Spread the spare seconds evenly (or trim a single headline that's too long).
        $seconds = array_map(fn (int $i): int => $times[$i], $picked);

        if ($used > $budget) {
            $seconds = [$budget];
        } else {
            $spare = $budget - $used;

            foreach ($seconds as $n => $value) {
                $seconds[$n] = $value + intdiv($spare, count($seconds)) + ($n < $spare % count($seconds) ? 1 : 0);
            }
        }

        $byId = array_column($sources, null, 'id');

        return array_map(fn (int $i, int $n): array => [
            'source' => $byId[$ordered[$i]['source_id']],
            'index' => $ordered[$i]['index'],
            'headline' => $ordered[$i]['headline'],
            'display_s' => $seconds[$n],
        ], $picked, array_keys($picked));
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function timeFor(Headline $headline, array $settings): int
    {
        $timing = $settings['timing'];

        if (NewsTimingMode::from($timing['mode']) === NewsTimingMode::Fixed) {
            return max(1, (int) $timing['seconds']);
        }

        $words = max(1, str_word_count($headline->title));
        $seconds = (int) ceil($timing['base_s'] + $words / max(1, $timing['words_per_minute']) * 60);

        return max((int) $timing['min_s'], min((int) $timing['max_s'], $seconds));
    }

    /**
     * @param  list<int>  $times
     */
    private function countFitting(array $times, int $start, int $budget): int
    {
        $used = 0;
        $fitting = 0;

        foreach (array_merge(array_slice($times, $start), array_slice($times, 0, $start)) as $time) {
            if ($fitting > 0 && $used + $time > $budget) {
                break;
            }

            $used += $time;
            $fitting++;
        }

        return max(1, $fitting);
    }

    /**
     * Which pass through the playlist this is, from the clock: the same for every device.
     */
    private function showingNumber(PlaylistItem $item): int
    {
        $loop = max(1, $item->playlist->totalDurationS());

        return intdiv(CarbonImmutable::now()->getTimestamp(), $loop);
    }

    /**
     * @param  list<NewsSource>  $sources
     * @param  list<array{source: NewsSource}>  $reel
     * @return array<string, array<string, mixed>>
     */
    private function presentSources(array $sources, array $reel): array
    {
        $used = array_unique(array_map(fn (array $entry): int => $entry['source']->id, $reel));
        $present = [];

        foreach ($sources as $source) {
            if (in_array($source->id, $used, true)) {
                $present[$source->sqid] = [
                    'name' => DisplayFormat::ascii($source->name, 24),
                    'accent' => $source->accent_color,
                    'logo' => $source->logo_hash === null ? null : [
                        'id' => $source->logo_hash,
                        'url' => route('api.v1.assets.show', $source->logo_hash, absolute: false),
                        'format' => LogoConverter::FORMAT,
                        'width' => $this->logos->width,
                        'height' => $this->logos->height,
                        'hash' => $source->logo_hash,
                    ],
                ];
            }
        }

        return $present;
    }
}
