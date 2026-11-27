<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Interruption;
use App\Models\User;

/**
 * Owners manage their interruptions. Only messages can be edited; interruptions from
 * weather and calendar sources update themselves, but can be cleared or deleted.
 */
final class InterruptionPolicy
{
    public function update(User $user, Interruption $interruption): bool
    {
        return $interruption->user_id === $user->id;
    }

    public function delete(User $user, Interruption $interruption): bool
    {
        return $interruption->user_id === $user->id;
    }
}
