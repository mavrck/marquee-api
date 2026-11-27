<?php

declare(strict_types=1);

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_password_can_be_changed_and_this_session_stays_signed_in(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->from('/settings/profile')
            ->put('/user/password', [
                'current_password' => 'password',
                'password' => 'a-new-long-password',
                'password_confirmation' => 'a-new-long-password',
            ])
            ->assertRedirect('/settings/profile')
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('a-new-long-password', $user->refresh()->password));
        $this->get('/screens')->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_other_sessions_are_signed_out_after_a_password_change(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        // The password is changed somewhere else (another browser).
        $user->forceFill(['password' => Hash::make('changed-elsewhere')])->save();

        // The next request loads the user fresh, as a real one would.
        $this->app['auth']->forgetGuards();

        $this->get('/screens')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_the_current_password_must_be_correct(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/user/password', [
                'current_password' => 'wrong-password',
                'password' => 'a-new-long-password',
                'password_confirmation' => 'a-new-long-password',
            ])
            ->assertSessionHasErrorsIn('updatePassword', ['current_password']);

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_the_new_password_must_be_confirmed(): void
    {
        $this->actingAs(User::factory()->create())
            ->put('/user/password', [
                'current_password' => 'password',
                'password' => 'a-new-long-password',
                'password_confirmation' => 'something-else',
            ])
            ->assertSessionHasErrorsIn('updatePassword', ['password']);
    }
}
