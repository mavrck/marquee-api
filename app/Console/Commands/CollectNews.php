<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\CollectNewsSource;
use App\Models\NewsSource;
use App\Services\Feeds\NewsCollector;
use Illuminate\Console\Command;

/**
 * Scheduled every ten minutes (routes/console.php): queues a CollectNewsSource job for
 * every news source, except ones backing off after failures.
 */
final class CollectNews extends Command
{
    /**
     * @var string
     */
    protected $signature = 'news:collect
                            {--source= : Only this news source (its public ID, such as nws_6vr3d7)}
                            {--force : Include sources backing off after failures}
                            {--sync : Fetch now in this process instead of queueing jobs}';

    /**
     * @var string
     */
    protected $description = 'Refresh the headlines of every news source';

    public function handle(NewsCollector $collector): int
    {
        if ($this->option('source') !== null) {
            $source = NewsSource::query()->findBySqid((string) $this->option('source'));

            if ($source === null) {
                $this->components->error("No news source with the ID \"{$this->option('source')}\".");

                return self::FAILURE;
            }

            $sources = collect([$source]);
        } else {
            $sources = $this->option('force') ? NewsSource::query()->get() : $collector->due();
        }

        if ($sources->isEmpty()) {
            $this->components->info('No news sources to refresh.');

            return self::SUCCESS;
        }

        if (! $this->option('sync')) {
            $sources->each(fn (NewsSource $source) => CollectNewsSource::dispatch($source));
            $this->components->info("Queued {$sources->count()} ".($sources->count() === 1 ? 'news source' : 'news sources').'.');

            return self::SUCCESS;
        }

        foreach ($sources as $source) {
            $added = $collector->collect($source);
            $source->refresh();

            $source->last_error === null
                ? $this->components->twoColumnDetail($source->name, $added > 0 ? "{$added} new" : 'up to date')
                : $this->components->twoColumnDetail($source->name, "<fg=red>failed: {$source->last_error}</>");
        }

        return self::SUCCESS;
    }
}
