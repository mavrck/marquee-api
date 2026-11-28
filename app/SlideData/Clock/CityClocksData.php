<?php

declare(strict_types=1);

namespace App\SlideData\Clock;

use App\Models\PlaylistItem;
use App\Models\Screen;
use App\SlideData\SlideContent;
use App\SlideData\SlideDataProvider;
use App\Support\DisplayFormat;
use App\Support\TimezonePosix;
use App\Templates\CityClocksTemplate;
use Carbon\CarbonImmutable;

/**
 * Content for clock.cities: each city's name and time zone. The device keeps the clocks
 * ticking from its own clock, so no times are sent; the POSIX rule covers daylight
 * saving changes. See docs/templates/clock.cities.md.
 */
final class CityClocksData implements SlideDataProvider
{
    public function __construct(
        private readonly TimezonePosix $timezones,
    ) {}

    public function content(PlaylistItem $item, Screen $screen): SlideContent
    {
        $now = CarbonImmutable::now();

        return new SlideContent(
            content: [
                'cities' => array_map(fn (array $city): array => [
                    'name' => DisplayFormat::ascii($city['name'], CityClocksTemplate::NAME_LENGTH),
                    'timezone' => $city['timezone'],
                    'timezone_posix' => $this->timezones->for($city['timezone']),
                    // Right now; the POSIX rule says when it changes.
                    'utc_offset_s' => $now->setTimezone($city['timezone'])->getOffset(),
                ], $item->slide->settings['cities']),
            ],
            dataAsOf: $now,
        );
    }
}
