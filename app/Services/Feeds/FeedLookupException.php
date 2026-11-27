<?php

declare(strict_types=1);

namespace App\Services\Feeds;

use RuntimeException;

/**
 * The URL couldn't be used as a news feed. The message is safe to show to the user.
 */
final class FeedLookupException extends RuntimeException {}
