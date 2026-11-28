<?php

declare(strict_types=1);

namespace App\SlideData\Monitor;

use App\Enums\SiteStatus;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Models\SiteCheck;
use App\SlideData\SlideContent;
use App\SlideData\SlideDataProvider;
use App\Support\DisplayFormat;
use App\Templates\MonitorSiteTemplate;
use Carbon\CarbonImmutable;

/**
 * Content for monitor.site: each site's latest check. Never checks during a device
 * request; `sites:check` does that every five minutes. See docs/templates/monitor.site.md.
 */
final class MonitorSiteData implements SlideDataProvider
{
    /**
     * Checks older than this mean `sites:check` isn't running: the slide is stale.
     */
    private const int STALE_AFTER_MINUTES = 15;

    public function content(PlaylistItem $item, Screen $screen): SlideContent
    {
        $sites = $item->slide->settings['sites'];
        $checks = SiteCheck::query()
            ->whereIn('url_hash', array_map(fn (array $site): string => SiteCheck::hashFor($site['url']), $sites))
            ->get()
            ->keyBy('url_hash');

        $checkedAt = [];
        $content = [];

        foreach ($sites as $site) {
            $check = $checks->get(SiteCheck::hashFor($site['url']));

            if ($check !== null) {
                $checkedAt[] = $check->checked_at;
            }

            $content[] = [
                'name' => DisplayFormat::ascii($site['name'], MonitorSiteTemplate::NAME_LENGTH),
                'status' => ($check?->status() ?? SiteStatus::Unknown)->value,
                'response_ms' => $check?->response_ms,
            ];
        }

        $oldest = $checkedAt === [] ? CarbonImmutable::now() : min($checkedAt);

        return new SlideContent(
            content: ['sites' => $content],
            dataAsOf: $oldest,
            stale: $oldest->lessThan(CarbonImmutable::now()->subMinutes(self::STALE_AFTER_MINUTES)),
        );
    }
}
