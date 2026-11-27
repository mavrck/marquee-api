<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\FindNewsSourceLogo;
use App\Models\NewsSource;
use App\Services\Logos\NewsSourceLogos;
use Illuminate\Console\Command;

/**
 * Scheduled weekly (routes/console.php): looks again for the logos of news sources
 * whose logo was found automatically or not at all. User-chosen logos are left alone.
 */
final class FindLogos extends Command
{
    /**
     * @var string
     */
    protected $signature = 'logo:find
                            {--source= : Only this news source (its public ID, such as nws_6vr3d7)}
                            {--sync : Look now in this process instead of queueing jobs}';

    /**
     * @var string
     */
    protected $description = 'Look again for news source logos that were found automatically';

    public function handle(): int
    {
        $query = NewsSource::query()->where(fn ($query) => $query
            ->whereNull('logo_source')
            ->orWhereIn('logo_source', [NewsSourceLogos::FROM_FEED, NewsSourceLogos::FROM_SITE]));

        if ($this->option('source') !== null) {
            $query->whereKey(NewsSource::query()->findBySqid((string) $this->option('source'))?->id ?? 0);
        }

        $sources = $query->get();

        foreach ($sources as $source) {
            $this->option('sync') ? FindNewsSourceLogo::dispatchSync($source) : FindNewsSourceLogo::dispatch($source);
        }

        $count = $sources->count().' '.($sources->count() === 1 ? 'news source' : 'news sources');
        $this->components->info($this->option('sync') ? "Checked {$count}." : "Queued {$count}.");

        return self::SUCCESS;
    }
}
