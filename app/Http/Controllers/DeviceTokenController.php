<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Responses\IssuedTokenResponse;
use App\Models\Device;
use App\Models\Screen;
use App\Services\DeviceService;

/**
 * Replaces a device's API token. The new token comes back as JSON, once.
 */
final class DeviceTokenController extends Controller
{
    public function __invoke(Screen $screen, Device $device, DeviceService $devices): IssuedTokenResponse
    {
        $this->authorize('update', $screen);

        return new IssuedTokenResponse($device, $devices->issueToken($device));
    }
}
