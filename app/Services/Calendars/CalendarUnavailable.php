<?php

declare(strict_types=1);

namespace App\Services\Calendars;

use RuntimeException;

/**
 * A calendar couldn't be fetched or read. The message is safe to show to the user.
 */
final class CalendarUnavailable extends RuntimeException {}
