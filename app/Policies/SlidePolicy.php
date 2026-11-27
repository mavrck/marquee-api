<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Slide;
use App\Models\User;

final class SlidePolicy
{
    public function update(User $user, Slide $slide): bool
    {
        return $slide->user_id === $user->id;
    }

    public function delete(User $user, Slide $slide): bool
    {
        return $slide->user_id === $user->id;
    }
}
