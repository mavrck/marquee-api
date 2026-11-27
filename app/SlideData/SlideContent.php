<?php

declare(strict_types=1);

namespace App\SlideData;

use Carbon\CarbonImmutable;

/**
 * A slide's content for one showing: the template's payload plus where it came from.
 */
final readonly class SlideContent
{
    /**
     * @param  array<string, mixed>  $content  The template's "Data" section (see docs/templates).
     */
    public function __construct(
        public array $content,
        /** When the upstream data was collected. */
        public CarbonImmutable $dataAsOf,
        /** True when upstream failed and this is older cached data. */
        public bool $stale = false,
    ) {}
}
