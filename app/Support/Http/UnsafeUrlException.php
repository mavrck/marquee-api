<?php

declare(strict_types=1);

namespace App\Support\Http;

use RuntimeException;

/**
 * The URL isn't one Marquee will fetch: wrong scheme or port, or it points at a
 * private or local network address. The message is safe to show to the user.
 */
final class UnsafeUrlException extends RuntimeException {}
