<?php

declare(strict_types=1);

namespace App\Services\Logos;

/**
 * A logo converted for the display: the RGB565 bytes devices draw, and a PNG of the
 * same pixels for the web UI.
 */
final readonly class ConvertedLogo
{
    public function __construct(
        public string $bitmap,
        public string $preview,
    ) {}
}
