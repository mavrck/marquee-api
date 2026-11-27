<?php

declare(strict_types=1);

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_screen(): void
    {
        $this->get('/settings/profile')->assertRedirect('/login');
    }

    public function test_the_account_page_renders(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/settings/profile')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Settings/Profile'));
    }

    public function test_the_name_can_be_changed_without_the_password(): void
    {
        $user = User::factory()->create(['name' => 'Old Name', 'email' => 'me@example.com']);

        $this->actingAs($user)
            ->from('/settings/profile')
            ->put('/user/profile-information', ['name' => 'New Name', 'email' => 'me@example.com'])
            ->assertRedirect('/settings/profile')
            ->assertSessionHasNoErrors();

        $this->assertSame('New Name', $user->refresh()->name);
    }

    public function test_changing_the_email_requires_the_current_password(): void
    {
        $user = User::factory()->create(['email' => 'me@example.com']);

        $this->actingAs($user)
            ->from('/settings/profile')
            ->put('/user/profile-information', ['name' => $user->name, 'email' => 'new@example.com'])
            ->assertSessionHasErrorsIn('updateProfileInformation', ['current_password']);

        $this->actingAs($user)
            ->put('/user/profile-information', ['name' => $user->name, 'email' => 'new@example.com', 'current_password' => 'wrong-password'])
            ->assertSessionHasErrorsIn('updateProfileInformation', ['current_password']);

        $this->assertSame('me@example.com', $user->refresh()->email);
    }

    public function test_the_email_can_be_changed_with_the_current_password(): void
    {
        $user = User::factory()->create(['email' => 'me@example.com']);

        $this->actingAs($user)
            ->put('/user/profile-information', ['name' => $user->name, 'email' => 'new@example.com', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertSame('new@example.com', $user->refresh()->email);
    }

    public function test_the_email_must_not_belong_to_another_account(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/user/profile-information', ['name' => $user->name, 'email' => 'taken@example.com', 'current_password' => 'password'])
            ->assertSessionHasErrorsIn('updateProfileInformation', ['email']);
    }

    public function test_name_and_email_are_required(): void
    {
        $this->actingAs(User::factory()->create())
            ->put('/user/profile-information', ['name' => '', 'email' => 'not-an-email'])
            ->assertSessionHasErrorsIn('updateProfileInformation', ['name', 'email']);
    }
}
