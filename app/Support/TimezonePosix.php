<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeZone;
use Illuminate\Support\Facades\Cache;

/**
 * The POSIX TZ string for an IANA time zone ("America/New_York" → "EST5EDT,M3.2.0,M11.1.0"),
 * which the firmware passes to configTzTime(). Read from the footer of the system's
 * compiled zoneinfo file (TZif version 2 and later end with it).
 */
final class TimezonePosix
{
    public function __construct(
        private readonly string $zoneinfoPath = '/usr/share/zoneinfo',
    ) {}

    public function for(string $timezone): ?string
    {
        // Only real IANA names reach the file system.
        if (! in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            return null;
        }

        return Cache::rememberForever("timezone-posix:{$timezone}", fn (): ?string => $this->read($timezone));
    }

    private function read(string $timezone): ?string
    {
        $contents = @file_get_contents("{$this->zoneinfoPath}/{$timezone}");

        if ($contents === false || ! str_starts_with($contents, 'TZif')) {
            return null;
        }

        $trimmed = rtrim($contents, "\n");
        $footer = substr($trimmed, (int) strrpos($trimmed, "\n") + 1);

        return preg_match('/^[\x20-\x7E]{3,}$/', $footer) === 1 ? $footer : null;
    }
}
