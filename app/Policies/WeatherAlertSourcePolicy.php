<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\WeatherAlertSource;

final class WeatherAlertSourcePolicy
{
    public function update(User $user, WeatherAlertSource $source): bool
    {
        return $source->user_id === $user->id;
    }

    public function delete(User $user, WeatherAlertSource $source): bool
    {
        return $source->user_id === $user->id;
    }
}
