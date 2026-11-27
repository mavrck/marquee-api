<?php

declare(strict_types=1);

namespace App\Services\Feeds;

/**
 * The outcome of fetching one news source: how many new headlines it found, or why
 * the feed couldn't be read.
 */
final readonly class CollectResult
{
    public function __construct(
        public int $added,
        public ?string $error = null,
    ) {}

    public function succeeded(): bool
    {
        return $this->error === null;
    }
}
