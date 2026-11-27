<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ScreenResource;
use App\Models\Device;
use Illuminate\Http\Request;

final class ScreenController extends Controller
{
    /**
     * Show the screen of the device that owns the bearer token.
     */
    public function show(Request $request): ScreenResource
    {
        /** @var Device $device */
        $device = $request->user();

        return new ScreenResource($device->screen);
    }
}
