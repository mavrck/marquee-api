<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\NewsSource;
use App\Services\Logos\NewsSourceLogos;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Looks for a news source's logo again (the feed's image, then the website's icons), for
 * sources whose logo was found automatically or not found at all. Sites change their
 * icons. A logo the user chose is never touched.
 */
final class FindNewsSourceLogo implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public int $uniqueFor = 3600;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public NewsSource $source,
    ) {}

    public function uniqueId(): string
    {
        return (string) $this->source->id;
    }

    public function handle(NewsSourceLogos $logos): void
    {
        // Keeps a logo the user chose, and the current logo if nothing is found this
        // time (the site may be down).
        $logos->findAutomaticallyFromFeed($this->source);
    }
}
