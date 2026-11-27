<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\CalendarService;
use Illuminate\Console\Command;

final class SyncCalendars extends Command
{
    /**
     * @var string
     */
    protected $signature = 'calendars:sync';

    /**
     * @var string
     */
    protected $description = 'Read every calendar source and schedule interruptions for upcoming events';

    public function handle(CalendarService $calendars): int
    {
        $result = $calendars->syncAll();

        $this->components->info("Read {$result['sources']} ".($result['sources'] === 1 ? 'calendar' : 'calendars').'.');

        if ($result['failed'] > 0) {
            $this->components->warn("Couldn't read {$result['failed']}. The error is on each calendar.");
        }

        return self::SUCCESS;
    }
}
