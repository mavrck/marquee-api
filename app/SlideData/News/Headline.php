<?php

declare(strict_types=1);

namespace App\SlideData\News;

/**
 * A headline ready for the display: printable ASCII, length-limited.
 */
final readonly class Headline
{
    public function __construct(
        /** Short stable ID (a hash of the item's guid, link or title). */
        public string $id,
        public string $title,
        /** Unix seconds, or null when the feed gives no date. */
        public ?int $publishedAt,
    ) {}
}
