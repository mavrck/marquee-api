<?php

declare(strict_types=1);

namespace App\Console\Commands\Concerns;

/**
 * Prints a newly issued device token, which can't be shown again.
 */
trait ShowsDeviceToken
{
    private function showToken(string $token): void
    {
        $this->components->twoColumnDetail('API token', $token);
        $this->components->warn('Copy the token into the device\'s secrets.h now. It can\'t be shown again.');
    }
}
