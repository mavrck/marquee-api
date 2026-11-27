<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a news slide starts each time it comes round in the playlist.
 */
enum NewsRotation: string
{
    /** Pick up after the headlines shown last time. */
    case Continue = 'continue';

    /** Start from the first headline every time. */
    case Restart = 'restart';
}
