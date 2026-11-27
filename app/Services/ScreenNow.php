<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Playlist;
use App\Models\ScheduleBlock;

/**
 * What a screen shows at a given moment, after its schedule: the playlist and
 * brightness from the block that applies, or the screen's own when none does.
 */
final readonly class ScreenNow
{
    public function __construct(
        public ?Playlist $playlist,
        public int $brightness,
        public ?ScheduleBlock $block,
    ) {}
}
