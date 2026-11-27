<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SupportedTemplates;
use App\Http\Responses\PlaylistDocument;
use App\Models\Device;
use App\Services\ScheduleService;
use App\Support\TimezonePosix;
use Illuminate\Http\Request;

final class ScreenPlaylistController extends Controller
{
    /**
     * The playlist of the device's screen right now (after its schedule), limited to
     * templates the device can draw.
     */
    public function __invoke(Request $request, ScheduleService $schedule, TimezonePosix $timezones): PlaylistDocument
    {
        /** @var Device $device */
        $device = $request->user();
        $screen = $device->screen->load('playlist');

        return new PlaylistDocument(
            $screen,
            $schedule->now($screen, now()),
            SupportedTemplates::fromRequest($request),
            $timezones,
        );
    }
}
