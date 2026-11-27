<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class CreateUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_user_who_can_sign_in(): void
    {
        $this->artisan('user:create', ['--name' => 'Bill', '--email' => 'bill@example.com'])
            ->expectsQuestion('Password', 'a-long-password')
            ->expectsQuestion('Confirm password', 'a-long-password')
            ->assertSuccessful();

        $user = User::query()->where('email', 'bill@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('a-long-password', $user->password));
    }

    public function test_it_fails_when_the_passwords_do_not_match(): void
    {
        $this->artisan('user:create', ['--name' => 'Bill', '--email' => 'bill@example.com'])
            ->expectsQuestion('Password', 'a-long-password')
            ->expectsQuestion('Confirm password', 'something-else')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
