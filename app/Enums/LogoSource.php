<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a news source's logo came from.
 */
enum LogoSource: string
{
    /** The feed's own image, found automatically. */
    case Feed = 'feed';

    /** The website's icon, found automatically. */
    case Site = 'site';

    /** Uploaded by the user. */
    case Upload = 'upload';

    /** An image URL the user gave. */
    case Url = 'url';

    /**
     * Logos the user chose are never replaced by automatic lookups.
     */
    public function isChosenByUser(): bool
    {
        return match ($this) {
            self::Upload, self::Url => true,
            self::Feed, self::Site => false,
        };
    }
}
