<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How long each headline stays on a news slide.
 */
enum NewsTimingMode: string
{
    /** The same number of seconds for every headline. */
    case Fixed = 'fixed';

    /** Longer headlines stay up longer, at a reading speed. */
    case Reading = 'reading';
}
