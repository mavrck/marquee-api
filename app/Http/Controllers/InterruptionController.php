<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\InterruptionRequest;
use App\Models\Interruption;
use App\Models\Screen;
use App\Services\InterruptionService;
use Illuminate\Http\RedirectResponse;

/**
 * Sending a message to a screen from the web UI, and clearing interruptions.
 */
final class InterruptionController extends Controller
{
    public function __construct(
        private readonly InterruptionService $interruptions,
    ) {}

    public function store(InterruptionRequest $request, Screen $screen): RedirectResponse
    {
        $this->interruptions->sendMessage($screen, $request->messageAttributes());

        return back()->with('success', "Sent the message to \"{$screen->name}\".");
    }

    public function destroy(Screen $screen, Interruption $interruption): RedirectResponse
    {
        $this->authorize('update', $screen);

        $this->interruptions->clear($interruption);

        return back()->with('success', "Cleared \"{$interruption->title}\".");
    }
}
