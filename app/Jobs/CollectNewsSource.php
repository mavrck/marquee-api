<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\NewsSource;
use App\Services\Feeds\NewsCollector;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Reads one news source's feed (dispatched by news:collect every ten minutes).
 * Unique per source, so a slow feed can't pile up duplicate jobs.
 */
final class CollectNewsSource implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * One try: the next scheduled run is the retry.
     */
    public int $tries = 1;

    public int $timeout = 60;

    /**
     * Matches the schedule, so a stuck job can't block the source forever.
     */
    public int $uniqueFor = 600;

    /**
     * A source deleted before the job runs: nothing to do.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public NewsSource $source,
    ) {}

    public function uniqueId(): string
    {
        return (string) $this->source->id;
    }

    public function handle(NewsCollector $collector): void
    {
        $collector->collect($this->source);
    }
}
