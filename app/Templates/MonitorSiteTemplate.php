<?php

declare(strict_types=1);

namespace App\Templates;

use App\Jobs\CheckSites;
use App\Models\Slide;
use App\Models\User;
use App\SlideData\Monitor\MonitorSiteData;

/**
 * Whether a few websites are up, and how fast they answer. Checked every five minutes
 * by `sites:check`. See docs/templates/monitor.site.md.
 */
final class MonitorSiteTemplate extends Template
{
    public const string KEY = 'monitor.site';

    public const int MAX_SITES = 8;

    public const int NAME_LENGTH = 20;

    public function key(): string
    {
        return self::KEY;
    }

    public function name(): string
    {
        return 'Website monitor';
    }

    public function description(): string
    {
        return 'Up or down for up to eight websites, with how fast each answers. Checked every five minutes.';
    }

    public function summary(array $settings): string
    {
        $count = count($settings['sites'] ?? []);

        return match ($count) {
            0 => 'No sites yet',
            1 => '1 site',
            default => "{$count} sites",
        };
    }

    public function attributes(): array
    {
        return [
            'sites' => 'sites',
            'sites.*.name' => 'site name',
            'sites.*.url' => 'site URL',
            'show_response_time' => 'response time',
        ];
    }

    public function normalizeInput(array $input): array
    {
        if (isset($input['sites']) && is_array($input['sites'])) {
            $input['sites'] = array_values(array_map(fn (mixed $site): mixed => is_array($site) ? [
                'name' => trim((string) ($site['name'] ?? '')),
                'url' => trim((string) ($site['url'] ?? '')),
            ] : $site, $input['sites']));
        }

        return $input;
    }

    /**
     * Check the sites now rather than waiting up to five minutes.
     */
    public function afterSave(Slide $slide): void
    {
        $urls = array_values(array_unique(array_column($slide->settings['sites'] ?? [], 'url')));

        if ($urls !== []) {
            CheckSites::dispatch($urls);
        }
    }

    public function dataProvider(): string
    {
        return MonitorSiteData::class;
    }

    public function version(): int
    {
        return 1;
    }

    public function defaults(): array
    {
        return [
            'sites' => [],
            'show_response_time' => true,
        ];
    }

    public function rules(User $owner): array
    {
        return [
            'sites' => ['required', 'array', 'min:1', 'max:'.self::MAX_SITES],
            'sites.*' => ['array:name,url'],
            'sites.*.name' => ['required', 'string', 'max:'.self::NAME_LENGTH],
            'sites.*.url' => ['required', 'string', 'max:2048', 'url:http,https', 'distinct'],
            'show_response_time' => ['required', 'boolean'],
        ];
    }

    public function deviceSettings(): array
    {
        return ['show_response_time'];
    }
}
