<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\WeatherAlertService;
use Illuminate\Console\Command;

final class SyncWeatherAlerts extends Command
{
    /**
     * @var string
     */
    protected $signature = 'weather:alerts';

    /**
     * @var string
     */
    protected $description = 'Turn National Weather Service alerts for each weather alert source into interruptions';

    public function handle(WeatherAlertService $alerts): int
    {
        $result = $alerts->syncAll();

        $this->components->info("Checked {$result['sources']} ".($result['sources'] === 1 ? 'weather alert source' : 'weather alert sources').'.');

        if ($result['failed'] > 0) {
            $this->components->warn("Couldn't read alerts for {$result['failed']}. The error is on each source.");
        }

        return self::SUCCESS;
    }
}
