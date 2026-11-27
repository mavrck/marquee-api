<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\LogoSource;
use App\Jobs\FindNewsSourceLogo;
use App\Models\NewsSource;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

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
        $query = NewsSource::query()->where(fn (Builder $query) => $query
            ->whereNull('logo_source')
            ->orWhereIn('logo_source', [LogoSource::Feed, LogoSource::Site]));

        if ($this->option('source') !== null) {
            $source = NewsSource::query()->findBySqid((string) $this->option('source'));

            if ($source === null) {
                $this->components->error("No news source with the ID \"{$this->option('source')}\". ");

                return self::FAILURE;
            }

            $query->whereKey($source->id);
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
