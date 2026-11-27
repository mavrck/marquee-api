<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where an interruption came from.
 */
enum InterruptionSource: string
{
    /** A message someone sent from the web UI. */
    case Manual = 'manual';

    /** A severe weather alert for the screen's location. */
    case Weather = 'weather';

    /** A meeting about to start, from a calendar. */
    case Calendar = 'calendar';
}
