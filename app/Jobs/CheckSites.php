<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\SiteMonitor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Check a website monitor slide's sites straight after it's saved, so it doesn't wait
 * for the next five-minute run.
 */
final class CheckSites implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    /**
     * @param  list<string>  $urls
     */
    public function __construct(
        public array $urls,
    ) {}

    public function handle(SiteMonitor $monitor): void
    {
        foreach ($this->urls as $url) {
            $monitor->check($url);
        }
    }
}
