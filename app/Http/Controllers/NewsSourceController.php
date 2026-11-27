<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\NewsSourceRequest;
use App\Models\NewsSource;
use App\Models\Slide;
use App\Services\NewsSourceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

final class NewsSourceController extends Controller
{
    /**
     * Accent color offered for a new source.
     */
    private const string DEFAULT_ACCENT = '#F5A524';

    public function __construct(
        private readonly NewsSourceService $sources,
    ) {}

    public function index(Request $request): Response
    {
        $usage = $this->slideNamesBySource($request->user()->id);

        return Inertia::render('NewsSources/Index', [
            'sources' => $request->user()->newsSources()
                ->orderBy('name')
                ->get()
                ->map(fn (NewsSource $source): array => [
                    ...$this->present($source),
                    'used_by' => $usage[$source->id] ?? [],
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('NewsSources/Create', [
            'defaultAccentColor' => self::DEFAULT_ACCENT,
        ]);
    }

    public function store(NewsSourceRequest $request): RedirectResponse
    {
        $source = $this->sources->create($request->user(), $request->validated());

        return to_route('news-sources.index')->with('success', "Added \"{$source->name}\".");
    }

    public function edit(NewsSource $newsSource): Response
    {
        $this->authorize('update', $newsSource);

        return Inertia::render('NewsSources/Edit', [
            'source' => [
                ...$this->present($newsSource),
                'used_by' => $this->sources->slidesUsing($newsSource)->pluck('name')->all(),
            ],
            'logoSize' => ['width' => (int) config('marquee.logos.width'), 'height' => (int) config('marquee.logos.height')],
        ]);
    }

    public function update(NewsSourceRequest $request, NewsSource $newsSource): RedirectResponse
    {
        $this->sources->update($newsSource, $request->validated());

        return to_route('news-sources.index')->with('success', "Saved \"{$newsSource->name}\".");
    }

    public function destroy(NewsSource $newsSource): RedirectResponse
    {
        $this->authorize('delete', $newsSource);

        $this->sources->delete($newsSource);

        return to_route('news-sources.index')->with('success', "Deleted \"{$newsSource->name}\".");
    }

    /**
     * @return array<string, mixed>
     */
    private function present(NewsSource $source): array
    {
        return [
            'id' => $source->sqid,
            'name' => $source->name,
            'feed_url' => $source->feed_url,
            'site_url' => $source->site_url,
            'description' => $source->description,
            'accent_color' => $source->accent_color,
            // The hash in the URL changes with the logo, so the browser can cache it.
            'logo_url' => $source->logo_hash === null ? null : route('news-sources.logo.show', ['news_source' => $source, 'v' => $source->logo_hash]),
            'logo_source' => $source->logo_source,
            'logo_black_level' => (int) $source->logo_black_level,
            'status' => [
                'last_succeeded_at' => $source->last_succeeded_at?->toIso8601String(),
                'last_error' => $source->last_error,
                'failing_since' => $source->failure_count > 0 ? $source->last_fetched_at?->toIso8601String() : null,
            ],
        ];
    }

    /**
     * Fetch the feed now instead of waiting for the schedule.
     */
    public function refresh(NewsSource $newsSource): RedirectResponse
    {
        $this->authorize('update', $newsSource);

        $added = $this->sources->refresh($newsSource);
        $newsSource->refresh();

        return back()->with('success', $newsSource->last_error === null
            ? ($added > 0 ? "Found {$added} new ".($added === 1 ? 'headline' : 'headlines').'.' : 'No new headlines.')
            : "Couldn't read the feed: {$newsSource->last_error}");
    }

    /**
     * Names of the news slides using each of the user's sources, keyed by source ID.
     *
     * @return array<int, list<string>>
     */
    private function slideNamesBySource(int $userId): array
    {
        return Slide::query()
            ->where('user_id', $userId)
            ->where('template', 'news.headlines')
            ->orderBy('name')
            ->get()
            ->reduce(function (Collection $usage, Slide $slide): Collection {
                foreach ($slide->settings['news_source_ids'] ?? [] as $id) {
                    $usage[$id] = [...($usage[$id] ?? []), $slide->name];
                }

                return $usage;
            }, collect())
            ->all();
    }
}
