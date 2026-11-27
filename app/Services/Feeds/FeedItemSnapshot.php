<?php

declare(strict_types=1);

namespace App\Services\Feeds;

use DateTimeImmutable;

final readonly class FeedItemSnapshot
{
    public function __construct(
        public string $title,
        public ?string $link,
        /** The item's guid / id, used later to tell new stories from ones already seen. */
        public ?string $guid,
        public ?DateTimeImmutable $publishedAt,
    ) {}
}
