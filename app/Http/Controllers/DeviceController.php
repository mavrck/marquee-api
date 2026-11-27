<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\DeviceRequest;
use App\Models\Device;
use App\Models\Screen;
use App\Services\DeviceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * A screen's physical displays. Adding one returns its API token as JSON (called with
 * Inertia's useHttp), so the token is shown once and never stored in the session.
 */
final class DeviceController extends Controller
{
    public function __construct(
        private readonly DeviceService $devices,
    ) {}

    public function store(DeviceRequest $request, Screen $screen): JsonResponse
    {
        $device = $this->devices->register($screen, $request->validated('name'));

        return new JsonResponse([
            'device' => ['id' => $device->sqid, 'name' => $device->name],
            'token' => $this->devices->issueToken($device),
        ], 201);
    }

    public function update(DeviceRequest $request, Screen $screen, Device $device): RedirectResponse
    {
        $this->devices->rename($device, $request->validated('name'));

        return back()->with('success', "Renamed the device to \"{$device->name}\".");
    }

    public function destroy(Screen $screen, Device $device): RedirectResponse
    {
        $this->authorize('update', $screen);

        $this->devices->delete($device);

        return back()->with('success', "Removed \"{$device->name}\". Its token no longer works.");
    }
}
