<?php

declare(strict_types=1);

namespace App\Services\Feeds;

/**
 * The result of looking up a URL: the feed's own URL (which differs from the one
 * entered when it was found through a site's homepage) and what the feed contains.
 */
final readonly class FeedLookup
{
    public function __construct(
        public string $feedUrl,
        public FeedSnapshot $feed,
        public bool $discovered,
    ) {}
}
