<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\NewsSource;
use App\Services\Feeds\FeedLookupException;
use App\Services\Feeds\FeedLookupService;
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

    public function handle(NewsSourceLogos $logos, FeedLookupService $feeds): void
    {
        if ($logos->isChosenByUser($this->source)) {
            return;
        }

        try {
            $feedImage = $feeds->lookup($this->source->feed_url)->feed->imageUrl;
        } catch (FeedLookupException) {
            $feedImage = null;
        }

        // Keep the current logo if nothing is found this time (the site may be down).
        $logos->findAutomatically($this->source, $feedImage);
    }
}
