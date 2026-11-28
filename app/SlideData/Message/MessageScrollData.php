<?php

declare(strict_types=1);

namespace App\SlideData\Message;

use App\Models\PlaylistItem;
use App\Models\Screen;
use App\SlideData\SlideContent;
use App\SlideData\SlideDataProvider;
use App\Support\DisplayFormat;
use App\Templates\MessageScrollTemplate;
use Carbon\CarbonImmutable;

/**
 * Content for message.scroll: the slide's own text, in the display's printable ASCII.
 * See docs/templates/message.scroll.md.
 */
final class MessageScrollData implements SlideDataProvider
{
    public function content(PlaylistItem $item, Screen $screen): SlideContent
    {
        $settings = $item->slide->settings;
        $title = DisplayFormat::ascii((string) ($settings['title'] ?? ''), MessageScrollTemplate::TITLE_LENGTH);

        return new SlideContent(
            content: [
                'title' => $title === '' ? null : $title,
                'text' => DisplayFormat::ascii((string) $settings['text'], MessageScrollTemplate::TEXT_LENGTH),
            ],
            // The text is the slide's own: it's as fresh as the last edit.
            dataAsOf: CarbonImmutable::instance($item->slide->updated_at ?? now()),
        );
    }
}
