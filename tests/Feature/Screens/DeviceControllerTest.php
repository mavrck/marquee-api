<?php

declare(strict_types=1);

namespace Tests\Feature\Screens;

use App\Models\Device;
use App\Models\Screen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

final class DeviceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_a_device_returns_its_token_once_as_json(): void
    {
        $screen = Screen::factory()->create();

        $response = $this->actingAs($screen->user)
            ->postJson("/screens/{$screen->sqid}/devices", ['name' => 'Office wall'])
            ->assertCreated()
            ->assertJsonPath('device.name', 'Office wall');

        $device = $screen->devices()->sole();
        $response->assertJsonPath('device.id', $device->sqid);
        $this->assertTrue(PersonalAccessToken::findToken($response->json('token'))?->tokenable->is($device));
        $this->assertFalse(session()->has('token'), 'The token is never put in the session.');
    }

    public function test_the_new_token_works_against_the_api(): void
    {
        $screen = Screen::factory()->create();

        $token = $this->actingAs($screen->user)
            ->postJson("/screens/{$screen->sqid}/devices", ['name' => 'Office wall'])
            ->json('token');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/screen')->assertOk()->assertJsonPath('data.id', $screen->sqid);
    }

    public function test_a_device_needs_a_name(): void
    {
        $screen = Screen::factory()->create();

        $this->actingAs($screen->user)
            ->postJson("/screens/{$screen->sqid}/devices", ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_a_device_can_be_renamed(): void
    {
        $device = Device::factory()->create(['name' => 'Old']);

        $this->actingAs($device->screen->user)
            ->patch("/screens/{$device->screen->sqid}/devices/{$device->sqid}", ['name' => 'New'])
            ->assertRedirect();

        $this->assertSame('New', $device->refresh()->name);
    }

    public function test_rotating_the_token_replaces_it(): void
    {
        $device = Device::factory()->create();
        $old = $device->createToken('device')->plainTextToken;

        $new = $this->actingAs($device->screen->user)
            ->postJson("/screens/{$device->screen->sqid}/devices/{$device->sqid}/token")
            ->assertOk()
            ->json('token');

        $this->assertNotSame($old, $new);
        $this->assertNull(PersonalAccessToken::findToken($old));
        $this->assertNotNull(PersonalAccessToken::findToken($new));
    }

    public function test_removing_a_device_deletes_its_token(): void
    {
        $device = Device::factory()->create();
        $device->createToken('device');

        $this->actingAs($device->screen->user)
            ->delete("/screens/{$device->screen->sqid}/devices/{$device->sqid}")
            ->assertRedirect();

        $this->assertModelMissing($device);
        $this->assertSame(0, PersonalAccessToken::query()->count());
    }

    public function test_a_device_must_belong_to_the_screen_in_the_url(): void
    {
        $user = User::factory()->create();
        $screen = Screen::factory()->for($user)->create();
        $otherScreen = Screen::factory()->for($user)->create();
        $device = Device::factory()->for($otherScreen)->create();

        $this->actingAs($user)
            ->delete("/screens/{$screen->sqid}/devices/{$device->sqid}")
            ->assertNotFound();

        $this->assertModelExists($device);
    }

    public function test_other_users_devices_cannot_be_managed(): void
    {
        $device = Device::factory()->create(['name' => 'Theirs']);
        $screen = $device->screen;
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->postJson("/screens/{$screen->sqid}/devices", ['name' => 'Sneaky'])->assertForbidden();
        $this->actingAs($intruder)->patch("/screens/{$screen->sqid}/devices/{$device->sqid}", ['name' => 'Mine'])->assertForbidden();
        $this->actingAs($intruder)->postJson("/screens/{$screen->sqid}/devices/{$device->sqid}/token")->assertForbidden();
        $this->actingAs($intruder)->delete("/screens/{$screen->sqid}/devices/{$device->sqid}")->assertForbidden();

        $this->assertSame('Theirs', $device->refresh()->name);
        $this->assertSame(1, $screen->devices()->count());
    }
}
