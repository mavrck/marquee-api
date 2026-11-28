<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Whether a monitored website answered at its last check.
 */
enum SiteStatus: string
{
    case Up = 'up';
    case Down = 'down';

    /** Not checked yet (a site just added to a slide). */
    case Unknown = 'unknown';
}
