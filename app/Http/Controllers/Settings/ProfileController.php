<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The account page. The forms on it submit to Fortify's
 * PUT /user/profile-information and PUT /user/password routes.
 */
final class ProfileController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Settings/Profile');
    }
}
