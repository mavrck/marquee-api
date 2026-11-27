<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Device;
use App\Models\Screen;
use Illuminate\Support\Facades\DB;

final class DeviceService
{
    /**
     * The name given to a device's API token.
     */
    public const string TOKEN_NAME = 'device';

    /**
     * Add a physical display to a screen.
     */
    public function register(Screen $screen, string $name): Device
    {
        return $screen->devices()->create(['name' => $name]);
    }

    public function rename(Device $device, string $name): Device
    {
        $device->update(['name' => $name]);

        return $device;
    }

    /**
     * Issue a new bearer token for the device, revoking any it already has.
     *
     * @return string The plain-text token. It can't be retrieved again later.
     */
    public function issueToken(Device $device): string
    {
        $device->tokens()->delete();

        return $device->createToken(self::TOKEN_NAME)->plainTextToken;
    }

    /**
     * Remove a device and its API token. (Sanctum's tokens point at their device
     * without a database foreign key, so they're deleted here explicitly.)
     */
    public function delete(Device $device): void
    {
        DB::transaction(function () use ($device): void {
            $device->tokens()->delete();
            $device->delete();
        });
    }
}
