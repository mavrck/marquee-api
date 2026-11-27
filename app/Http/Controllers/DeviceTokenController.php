<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Screen;
use App\Services\DeviceService;
use Illuminate\Http\JsonResponse;

/**
 * Replaces a device's API token. The new token comes back as JSON, once.
 */
final class DeviceTokenController extends Controller
{
    public function __invoke(Screen $screen, Device $device, DeviceService $devices): JsonResponse
    {
        $this->authorize('update', $screen);

        return new JsonResponse([
            'device' => ['id' => $device->sqid, 'name' => $device->name],
            'token' => $devices->issueToken($device),
        ]);
    }
}
