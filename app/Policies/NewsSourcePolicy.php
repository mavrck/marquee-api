<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\NewsSource;
use App\Models\User;

final class NewsSourcePolicy
{
    public function update(User $user, NewsSource $newsSource): bool
    {
        return $newsSource->user_id === $user->id;
    }

    public function delete(User $user, NewsSource $newsSource): bool
    {
        return $newsSource->user_id === $user->id;
    }
}
