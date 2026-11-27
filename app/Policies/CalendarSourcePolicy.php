<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CalendarSource;
use App\Models\User;

final class CalendarSourcePolicy
{
    public function update(User $user, CalendarSource $source): bool
    {
        return $source->user_id === $user->id;
    }

    public function delete(User $user, CalendarSource $source): bool
    {
        return $source->user_id === $user->id;
    }
}
