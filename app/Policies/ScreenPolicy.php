<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Screen;
use App\Models\User;

/**
 * Devices are managed through their screen, so updating a screen also covers adding,
 * renaming, re-tokening and removing its devices.
 */
final class ScreenPolicy
{
    public function update(User $user, Screen $screen): bool
    {
        return $screen->user_id === $user->id;
    }

    public function delete(User $user, Screen $screen): bool
    {
        return $screen->user_id === $user->id;
    }
}
