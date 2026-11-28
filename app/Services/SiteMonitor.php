<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SiteCheck;
use App\Models\Slide;
use App\Support\Http\FetchFailedException;
use App\Support\Http\ResponseTooLargeException;
use App\Support\Http\SafeHttpClient;
use App\Support\Http\UnsafeUrlException;
use App\Templates\MonitorSiteTemplate;

/**
 * Checks the websites that website monitor slides list: up when they answer with an
 * HTTP status below 400, with how long that took. `sites:check` runs every five minutes;
 * each URL is checked once however many slides list it.
 */
final class SiteMonitor
{
    /**
     * Enough to know the site answered; a bigger page still counts as up.
     */
    private const int MAX_BYTES = 1_000_000;

    public function __construct(
        private readonly SafeHttpClient $http,
    ) {}

    /**
     * Every URL listed by a website monitor slide that isn't deleted.
     *
     * @return list<string>
     */
    public function urlsInUse(): array
    {
        return Slide::query()
            ->where('template', MonitorSiteTemplate::KEY)
            ->get()
            ->flatMap(fn (Slide $slide): array => array_column($slide->settings['sites'] ?? [], 'url'))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Check every URL in use, and forget checks of URLs no slide lists any more.
     *
     * @return array{checked: int, down: int}
     */
    public function checkAll(): array
    {
        $urls = $this->urlsInUse();
        $down = 0;

        foreach ($urls as $url) {
            $down += $this->check($url)->up ? 0 : 1;
        }

        SiteCheck::query()->whereNotIn('url_hash', array_map(SiteCheck::hashFor(...), $urls))->delete();

        return ['checked' => count($urls), 'down' => $down];
    }

    /**
     * Request the URL once and store the result.
     */
    public function check(string $url): SiteCheck
    {
        $started = hrtime(true);
        $status = null;
        $error = null;

        try {
            $response = $this->http->get($url, ['Accept' => 'text/html, */*;q=0.5'], self::MAX_BYTES);
            $status = $response->status;
            $up = $status < 400;
            $error = $up ? null : "HTTP {$status}";
        } catch (ResponseTooLargeException) {
            // It answered, with a big page.
            $up = true;
        } catch (FetchFailedException|UnsafeUrlException $e) {
            $up = false;
            $error = $e->getMessage();
        }

        $elapsedMs = (int) round((hrtime(true) - $started) / 1_000_000);

        return SiteCheck::query()->updateOrCreate(
            ['url_hash' => SiteCheck::hashFor($url)],
            [
                'url' => $url,
                'up' => $up,
                'http_status' => $status,
                // Only meaningful when it answered.
                'response_ms' => $up ? $elapsedMs : null,
                'error' => $error === null ? null : mb_substr($error, 0, 500),
                'checked_at' => now(),
            ],
        );
    }
}
