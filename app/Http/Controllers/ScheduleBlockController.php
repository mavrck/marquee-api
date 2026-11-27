<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ScheduleBlockRequest;
use App\Models\ScheduleBlock;
use App\Models\Screen;
use App\Services\ScheduleService;
use Illuminate\Http\RedirectResponse;

/**
 * A screen's schedule: time blocks with another playlist or brightness.
 */
final class ScheduleBlockController extends Controller
{
    public function __construct(
        private readonly ScheduleService $schedule,
    ) {}

    public function store(ScheduleBlockRequest $request, Screen $screen): RedirectResponse
    {
        $this->schedule->save($screen, null, $request->blockAttributes(), $request->playlist());

        return back()->with('success', 'Added the time block.');
    }

    public function update(ScheduleBlockRequest $request, Screen $screen, ScheduleBlock $scheduleBlock): RedirectResponse
    {
        $this->schedule->save($screen, $scheduleBlock, $request->blockAttributes(), $request->playlist());

        return back()->with('success', 'Saved the time block.');
    }

    public function destroy(Screen $screen, ScheduleBlock $scheduleBlock): RedirectResponse
    {
        $this->authorize('update', $screen);

        $this->schedule->delete($scheduleBlock);

        return back()->with('success', 'Removed the time block.');
    }
}
