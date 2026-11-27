<?php

declare(strict_types=1);

namespace App\Templates;

use App\Enums\NewsOrder;
use App\Enums\NewsRotation;
use App\Enums\NewsTimingMode;
use App\Models\NewsSource;
use App\Models\User;
use App\SlideData\News\NewsHeadlinesData;
use Illuminate\Validation\Rule;

/**
 * Headlines from one or more news sources. See docs/templates/news.headlines.md.
 */
final class NewsHeadlinesTemplate extends Template
{
    public const string KEY = 'news.headlines';

    public function key(): string
    {
        return self::KEY;
    }

    public function name(): string
    {
        return 'News headlines';
    }

    public function description(): string
    {
        return 'Headlines from your News Sources, each with its logo, rotating for as long as the slide is on screen.';
    }

    public function summary(array $settings): string
    {
        $count = count($settings['news_source_ids'] ?? []);
        $timing = NewsTimingMode::tryFrom($settings['timing']['mode'] ?? '') === NewsTimingMode::Fixed
            ? ($settings['timing']['seconds'] ?? 15).' s per headline'
            : 'timed by length';

        return ($count === 1 ? '1 source' : "{$count} sources").' · '.$timing;
    }

    public function attributes(): array
    {
        return [
            'news_source_ids' => 'News Sources',
            'news_source_ids.*' => 'News Source',
            'max_per_source' => 'headlines per source',
            'timing.seconds' => 'seconds per headline',
            'timing.words_per_minute' => 'reading speed',
            'timing.base_s' => 'extra seconds',
            'timing.min_s' => 'shortest time',
            'timing.max_s' => 'longest time',
            'max_age_h' => 'maximum age',
            'slide_ms' => 'transition length',
        ];
    }

    /**
     * Stored as database IDs; the web UI uses public IDs ("nws_…").
     */
    public function presentSettings(array $settings): array
    {
        $ids = $settings['news_source_ids'] ?? [];
        $sqids = NewsSource::query()->whereKey($ids)->get()->mapWithKeys(
            fn (NewsSource $source): array => [$source->id => $source->sqid],
        );

        $settings['news_source_ids'] = array_values(array_filter(array_map(fn (int $id): ?string => $sqids[$id] ?? null, $ids)));

        return $settings;
    }

    public function normalizeInput(array $input): array
    {
        if (isset($input['news_source_ids']) && is_array($input['news_source_ids'])) {
            // An unknown public ID becomes 0, which the exists rule then rejects.
            $input['news_source_ids'] = array_values(array_map(
                fn (mixed $sqid): int => is_string($sqid) ? (NewsSource::keyFromSqid($sqid) ?? 0) : 0,
                $input['news_source_ids'],
            ));
        }

        return $input;
    }

    public function dataProvider(): string
    {
        return NewsHeadlinesData::class;
    }

    public function version(): int
    {
        return 1;
    }

    public function defaults(): array
    {
        return [
            'news_source_ids' => [],
            'max_per_source' => 5,
            'order' => NewsOrder::BySource->value,
            'timing' => [
                'mode' => NewsTimingMode::Reading->value,
                'seconds' => 15,
                'words_per_minute' => 180,
                'base_s' => 4,
                'min_s' => 8,
                'max_s' => 20,
            ],
            'rotation' => NewsRotation::Continue->value,
            'max_age_h' => 24,
            'slide_ms' => 700,
            'show_position' => true,
            'show_age' => true,
            'timer_bar' => true,
        ];
    }

    public function rules(User $owner): array
    {
        return [
            'news_source_ids' => ['required', 'array', 'min:1'],
            'news_source_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('news_sources', 'id')->where('user_id', $owner->id),
            ],
            'max_per_source' => ['required', 'integer', 'between:1,20'],
            'order' => ['required', Rule::enum(NewsOrder::class)],
            'timing' => ['required', 'array'],
            'timing.mode' => ['required', Rule::enum(NewsTimingMode::class)],
            'timing.seconds' => ['required', 'integer', 'between:3,120'],
            'timing.words_per_minute' => ['required', 'integer', 'between:60,600'],
            'timing.base_s' => ['required', 'integer', 'between:0,30'],
            'timing.min_s' => ['required', 'integer', 'between:1,120'],
            'timing.max_s' => ['required', 'integer', 'between:1,120', 'gte:timing.min_s'],
            'rotation' => ['required', Rule::enum(NewsRotation::class)],
            'max_age_h' => ['required', 'integer', 'between:1,720'],
            'slide_ms' => ['required', 'integer', 'between:0,5000'],
            'show_position' => ['required', 'boolean'],
            'show_age' => ['required', 'boolean'],
            'timer_bar' => ['required', 'boolean'],
        ];
    }

    public function deviceSettings(): array
    {
        return ['slide_ms', 'show_position', 'show_age', 'timer_bar'];
    }
}
