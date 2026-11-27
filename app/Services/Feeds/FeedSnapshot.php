<?php

declare(strict_types=1);

namespace App\Services\Feeds;

/**
 * What a feed said about itself at the time it was read.
 */
final readonly class FeedSnapshot
{
    /**
     * @param  list<FeedItemSnapshot>  $items  Newest first, as the feed lists them.
     */
    public function __construct(
        public string $format,
        public ?string $title,
        public ?string $siteUrl,
        public ?string $description,
        public ?string $imageUrl,
        public array $items,
    ) {}
}
