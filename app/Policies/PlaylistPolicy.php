<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Playlist;
use App\Models\User;

final class PlaylistPolicy
{
    public function update(User $user, Playlist $playlist): bool
    {
        return $playlist->user_id === $user->id;
    }

    public function delete(User $user, Playlist $playlist): bool
    {
        return $playlist->user_id === $user->id;
    }
}
