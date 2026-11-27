<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Screen;
use App\Services\DeviceService;
use Illuminate\Console\Command;

final class CreateDevice extends Command
{
    /**
     * @var string
     */
    protected $signature = 'device:create
                            {screen : The public ID of the screen this display shows, such as scr_k3j9mq}
                            {name : A name for the physical display, for example "Office wall"}';

    /**
     * @var string
     */
    protected $description = 'Register a physical display on a screen and issue its API token';

    public function handle(DeviceService $devices): int
    {
        $screen = Screen::query()->findBySqid((string) $this->argument('screen'));

        if ($screen === null) {
            $this->components->error("No screen with the ID \"{$this->argument('screen')}\". Screen IDs look like scr_k3j9mq.");

            return self::FAILURE;
        }

        $name = trim((string) $this->argument('name'));

        if ($name === '' || mb_strlen($name) > 255) {
            $this->components->error('The name must be between 1 and 255 characters.');

            return self::FAILURE;
        }

        $device = $devices->register($screen, $name);
        $token = $devices->issueToken($device);

        $this->components->info("Added device \"{$device->name}\" ({$device->sqid}) to screen \"{$screen->name}\".");
        $this->components->twoColumnDetail('API token', $token);
        $this->components->warn('Copy the token into the device\'s secrets.h now. It can\'t be shown again.');

        return self::SUCCESS;
    }
}
