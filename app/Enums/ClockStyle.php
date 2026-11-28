<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How a clock slide draws the time.
 */
enum ClockStyle: string
{
    /** A clock face with hands. */
    case Analog = 'analog';

    /** Digits, in the screen's 12- or 24-hour format. */
    case Digital = 'digital';
}
