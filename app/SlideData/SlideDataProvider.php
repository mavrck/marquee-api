<?php

declare(strict_types=1);

namespace App\SlideData;

use App\Models\PlaylistItem;
use App\Models\Screen;

/**
 * Produces a slide's content for a screen. One per template (Template::dataProvider()).
 */
interface SlideDataProvider
{
    /**
     * @throws SlideDataUnavailable
     */
    public function content(PlaylistItem $item, Screen $screen): SlideContent;
}
