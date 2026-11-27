<?php

declare(strict_types=1);

namespace App\Support\Http;

use RuntimeException;

/**
 * The fetch was allowed but didn't work: no connection, timeout, too many redirects,
 * or too large. The message is safe to show to the user.
 */
final class FetchFailedException extends RuntimeException {}
