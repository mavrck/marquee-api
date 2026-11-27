<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\NewsSourceRequest;
use App\Models\NewsSource;
use App\Services\NewsSourceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $usage = $this->sources->slideNamesBySource($request->user());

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

        return to_route('news-sources.index')->with('success', "Deleted \"{$newsSource->name}\". You can restore it from Recently deleted.");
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

        $result = $this->sources->refresh($newsSource);

        return back()->with('success', match (true) {
            ! $result->succeeded() => "Couldn't read the feed: {$result->error}",
            $result->added > 0 => "Found {$result->added} new ".($result->added === 1 ? 'headline' : 'headlines').'.',
            default => 'No new headlines.',
        });
    }
}
