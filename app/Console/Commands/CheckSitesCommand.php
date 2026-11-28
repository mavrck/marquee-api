<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\SiteMonitor;
use Illuminate\Console\Command;

final class CheckSitesCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'sites:check';

    /**
     * @var string
     */
    protected $description = 'Check every website that website monitor slides list';

    public function handle(SiteMonitor $monitor): int
    {
        $result = $monitor->checkAll();

        $this->components->info("Checked {$result['checked']} ".($result['checked'] === 1 ? 'site' : 'sites').", {$result['down']} down.");

        return self::SUCCESS;
    }
}
