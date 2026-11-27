<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Models\Device;
use App\Models\Screen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ScreenCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_screen_stores_the_screen_for_the_user(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->artisan('screen:create', ['name' => 'Living Room', '--user' => 'owner@example.com', '--width' => 128, '--height' => 32])
            ->expectsOutputToContain('Created screen "Living Room"')
            ->assertSuccessful();

        $screen = $user->screens()->where('slug', 'living-room')->firstOrFail();
        $this->assertSame(128, $screen->width_px);
        $this->assertSame(32, $screen->height_px);
        $this->assertSame('America/New_York', $screen->timezone);
        $this->assertSame(0, $screen->devices()->count());
    }

    public function test_create_screen_with_a_device_adds_it_and_issues_a_token(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->artisan('screen:create', ['name' => 'Office', '--user' => 'owner@example.com', '--device' => 'Office wall'])
            ->expectsOutputToContain('Added device "Office wall"')
            ->expectsOutputToContain('API token')
            ->assertSuccessful();

        $device = $user->screens()->sole()->devices()->sole();
        $this->assertSame('Office wall', $device->name);
        $this->assertSame(1, $device->tokens()->count());
    }

    public function test_create_screen_requires_an_existing_user(): void
    {
        $this->artisan('screen:create', ['name' => 'Office', '--user' => 'nobody@example.com'])
            ->assertFailed();

        $this->assertDatabaseCount('screens', 0);
    }

    public function test_slugs_are_unique_per_user_not_globally(): void
    {
        $owner = User::factory()->create(['email' => 'owner@example.com']);
        Screen::factory()->for($owner)->create(['slug' => 'office']);
        User::factory()->create(['email' => 'other@example.com']);

        $this->artisan('screen:create', ['name' => 'Office', '--user' => 'owner@example.com'])->assertFailed();
        $this->artisan('screen:create', ['name' => 'Office', '--user' => 'other@example.com'])->assertSuccessful();
    }

    public function test_create_screen_rejects_an_invalid_time_zone(): void
    {
        User::factory()->create(['email' => 'owner@example.com']);

        $this->artisan('screen:create', ['name' => 'Office', '--user' => 'owner@example.com', '--timezone' => 'Mars/Olympus'])
            ->assertFailed();
    }

    public function test_create_device_adds_a_display_to_the_screen_and_issues_a_token(): void
    {
        $screen = Screen::factory()->create();

        $this->artisan('device:create', ['screen' => $screen->sqid, 'name' => 'Office wall'])
            ->expectsOutputToContain('Added device "Office wall"')
            ->assertSuccessful();

        $device = $screen->devices()->sole();
        $this->assertSame('Office wall', $device->name);
        $this->assertSame(1, $device->tokens()->count());
    }

    public function test_create_device_fails_for_an_unknown_screen(): void
    {
        $this->artisan('device:create', ['screen' => 'scr_zzzzzz', 'name' => 'Office wall'])->assertFailed();
        $this->artisan('device:create', ['screen' => '1', 'name' => 'Office wall'])->assertFailed();
    }

    public function test_create_device_rejects_another_models_id(): void
    {
        $device = Device::factory()->create();

        $this->artisan('device:create', ['screen' => $device->sqid, 'name' => 'Office wall'])
            ->expectsOutputToContain('Screen IDs look like scr_')
            ->assertFailed();
    }

    public function test_rotate_device_token_replaces_the_current_token(): void
    {
        $device = Device::factory()->create();
        $device->createToken('device');
        $oldTokenId = $device->tokens()->value('id');

        $this->artisan('device:rotate-token', ['device' => $device->sqid, '--force' => true])
            ->assertSuccessful();

        $this->assertSame(1, $device->tokens()->count());
        $this->assertNotSame($oldTokenId, $device->tokens()->value('id'));
    }

    public function test_rotate_device_token_fails_for_an_unknown_device(): void
    {
        $this->artisan('device:rotate-token', ['device' => 'dev_zzzzzz'])->assertFailed();
    }
}
