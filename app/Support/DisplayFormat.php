<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Values the way the display shows them: rounded numbers, short clock times and
 * printable ASCII (the firmware's fonts have nothing else).
 */
final class DisplayFormat
{
    public static function round(mixed $value): ?int
    {
        return is_numeric($value) ? (int) round((float) $value) : null;
    }

    /**
     * "2026-11-27T17:19" → "5:19PM", or "17:19" on a 24-hour screen.
     */
    public static function clock(string $localTime, bool $twentyFourHour): string
    {
        $time = CarbonImmutable::parse($localTime);

        return $twentyFourHour ? $time->format('G:i') : $time->format('g:iA');
    }

    /**
     * @return array{temp: string, speed: string, precip: string}
     */
    public static function weatherUnits(string $units): array
    {
        return $units === 'metric'
            ? ['temp' => 'C', 'speed' => 'km/h', 'precip' => 'mm']
            : ['temp' => 'F', 'speed' => 'mph', 'precip' => 'in'];
    }

    /**
     * Printable ASCII only (0x20–0x7E): accents and curly quotes become their plain
     * equivalents, anything else is dropped, whitespace is collapsed.
     */
    public static function ascii(string $text, int $limit = 0): string
    {
        $text = Str::ascii(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $text = (string) preg_replace('/[^\x20-\x7E]+/', ' ', $text);
        $text = trim((string) preg_replace('/\s+/', ' ', $text));

        return $limit > 0 ? Str::limit($text, $limit - 3, '...') : $text;
    }
}
