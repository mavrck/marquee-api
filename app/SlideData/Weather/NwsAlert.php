<?php

declare(strict_types=1);

namespace App\SlideData\Weather;

use Carbon\CarbonImmutable;

/**
 * One active alert from the US National Weather Service.
 */
final readonly class NwsAlert
{
    public function __construct(
        public string $id,
        public string $event,
        public ?string $headline,
        public string $severity,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
    ) {}
}
