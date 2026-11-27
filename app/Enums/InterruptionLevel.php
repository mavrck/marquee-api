<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How serious an interruption is. It sets the color, and the firmware may also use it
 * for an icon.
 */
enum InterruptionLevel: string
{
    /** Good to know: a meeting about to start, a reminder. */
    case Info = 'info';

    /** Pay attention: a weather watch, something that needs doing soon. */
    case Warning = 'warning';

    /** Act now: a tornado warning, a fire drill. */
    case Danger = 'danger';

    public function color(): string
    {
        return match ($this) {
            self::Info => '#5AC8FA',
            self::Warning => '#FF9F0A',
            self::Danger => '#FF3B30',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Info => 'Info',
            self::Warning => 'Warning',
            self::Danger => 'Danger',
        };
    }
}
