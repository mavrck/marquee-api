<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How a news slide orders headlines from several sources.
 */
enum NewsOrder: string
{
    /** All of one source's headlines, then the next source's. */
    case BySource = 'by_source';

    /** One headline from each source in turn. */
    case Interleave = 'interleave';
}
