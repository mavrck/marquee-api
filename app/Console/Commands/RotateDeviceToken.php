<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Device;
use App\Services\DeviceService;
use Illuminate\Console\Command;

final class RotateDeviceToken extends Command
{
    /**
     * @var string
     */
    protected $signature = 'device:rotate-token
                            {device : The device\'s public ID, such as dev_8wq2r7}
                            {--force : Revoke the current token without asking}';

    /**
     * @var string
     */
    protected $description = 'Replace a device\'s API token, revoking the current one';

    public function handle(DeviceService $devices): int
    {
        $device = Device::query()->findBySqid((string) $this->argument('device'));

        if ($device === null) {
            $this->components->error("No device with the ID \"{$this->argument('device')}\". Device IDs look like dev_8wq2r7.");

            return self::FAILURE;
        }

        if ($device->tokens()->exists() && ! $this->option('force')
            && ! $this->confirm("Revoke {$device->name}'s current token? It will stop working until it has the new one.")) {
            return self::FAILURE;
        }

        $token = $devices->issueToken($device);

        $this->components->info("Rotated the token for \"{$device->name}\".");
        $this->components->twoColumnDetail('API token', $token);
        $this->components->warn('Copy the token into the device\'s secrets.h now. It can\'t be shown again.');

        return self::SUCCESS;
    }
}
