<?php

declare(strict_types=1);

namespace Tests\Feature\Screens;

use App\Models\Device;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

final class ScreenControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_screen(): void
    {
        $this->get('/screens')->assertRedirect('/login');
    }

    public function test_the_home_page_and_old_dashboard_lead_to_the_screens(): void
    {
        $this->get('/')->assertRedirect('/screens');
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect('/screens');
    }

    public function test_the_index_lists_only_the_users_own_screens_by_name(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->for($user)->create(['name' => 'Everyday']);
        $office = Screen::factory()->for($user)->create(['name' => 'Office', 'playlist_id' => $playlist->id]);
        Device::factory()->for($office)->count(2)->create();
        Screen::factory()->for($user)->size(128, 32)->create(['name' => 'Kitchen']);
        Screen::factory()->create(['name' => 'Someone else\'s']);

        $this->actingAs($user)
            ->get('/screens')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Screens/Index')
                ->has('screens', 2)
                ->where('screens.0.name', 'Kitchen')
                ->where('screens.0.width_px', 128)
                ->where('screens.0.playlist_name', null)
                ->where('screens.0.device_count', 0)
                ->where('screens.1.id', $office->sqid)
                ->where('screens.1.playlist_name', 'Everyday')
                ->where('screens.1.device_count', 2)
                ->missing('screens.1.last_seen_at'));
    }

    public function test_the_create_page_offers_time_zones_and_every_playlist(): void
    {
        $user = User::factory()->create();
        $empty = Playlist::factory()->for($user)->create(['name' => 'Empty']);
        $weather = Playlist::factory()->for($user)->create(['name' => 'Weather']);
        PlaylistItem::factory()->for($weather)->create();

        $this->actingAs($user)
            ->get('/screens/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Screens/Create')
                ->missing('sizePresets')
                ->where('playlists', [
                    ['id' => $empty->sqid, 'name' => 'Empty'],
                    ['id' => $weather->sqid, 'name' => 'Weather'],
                ])
                ->where('timezones', fn ($groups): bool => collect($groups)->contains(
                    fn ($group): bool => $group['group'] === 'America'
                        && collect($group['options'])->contains(fn ($option): bool => $option['value'] === 'America/New_York' && $option['label'] === 'New York'),
                )));
    }

    public function test_a_screen_can_be_created_with_its_settings_and_playlist(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->for($user)->create();
        PlaylistItem::factory()->for($playlist)->create();

        $response = $this->actingAs($user)->post('/screens', $this->input(['playlist_id' => $playlist->sqid]));

        $screen = $user->screens()->sole();
        $response->assertRedirect("/screens/{$screen->sqid}/edit");
        $this->assertSame('Office', $screen->name);
        $this->assertSame('office', $screen->slug);
        $this->assertSame(40, $screen->brightness);
        $this->assertTrue($screen->clock_24h);
        $this->assertTrue($screen->playlist->is($playlist));
    }

    public function test_slugs_are_made_unique_automatically(): void
    {
        $user = User::factory()->create();
        Screen::factory()->for($user)->create(['slug' => 'office']);

        $this->actingAs($user)->post('/screens', $this->input())->assertSessionHasNoErrors();

        $this->assertTrue($user->screens()->where('slug', 'office-2')->exists());
    }

    public function test_input_is_validated(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/screens', $this->input(['name' => '', 'width_px' => 2, 'timezone' => 'Mars/Olympus', 'brightness' => 300, 'playlist_id' => 'pls_zzzzzz']))
            ->assertSessionHasErrors(['name', 'width_px', 'timezone', 'brightness', 'playlist_id']);
    }

    public function test_someone_elses_playlist_cannot_be_chosen(): void
    {
        $user = User::factory()->create();
        $theirs = Playlist::factory()->create();

        $this->actingAs($user)
            ->post('/screens', $this->input(['playlist_id' => $theirs->sqid]))
            ->assertSessionHasErrors(['playlist_id' => 'Choose one of your playlists.']);

        $this->assertSame(0, $user->screens()->count());
    }

    public function test_the_edit_page_shows_the_screen_and_its_devices(): void
    {
        $screen = Screen::factory()->create();
        $device = Device::factory()->for($screen)->create(['name' => 'Office wall']);
        $device->createToken('device');

        $this->actingAs($screen->user)
            ->get("/screens/{$screen->sqid}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Screens/Edit')
                ->where('screen.id', $screen->sqid)
                ->where('screen.playlist_id', null)
                ->where('devices.0.id', $device->sqid)
                ->where('devices.0.name', 'Office wall')
                ->has('devices.0.token_issued_at'));
    }

    public function test_the_size_is_information_and_never_limits_the_playlist(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->for($user)->create();
        PlaylistItem::factory()->for($playlist)->create();
        $screen = Screen::factory()->for($user)->create(['playlist_id' => $playlist->id]);

        $this->actingAs($user)
            ->put("/screens/{$screen->sqid}", $this->input(['width_px' => 128, 'height_px' => 128, 'playlist_id' => $playlist->sqid]))
            ->assertSessionHasNoErrors();

        $screen->refresh();
        $this->assertSame(128, $screen->width_px);
        $this->assertSame($playlist->id, $screen->playlist_id);
    }

    public function test_a_screen_can_be_updated_and_its_playlist_cleared(): void
    {
        $user = User::factory()->create();
        $screen = Screen::factory()->for($user)->create(['playlist_id' => Playlist::factory()->for($user)]);

        $this->actingAs($user)
            ->put("/screens/{$screen->sqid}", $this->input(['name' => 'Lobby', 'width_px' => 128, 'height_px' => 32, 'playlist_id' => '']))
            ->assertRedirect("/screens/{$screen->sqid}/edit");

        $screen->refresh();
        $this->assertSame('Lobby', $screen->name);
        $this->assertSame(128, $screen->width_px);
        $this->assertNull($screen->playlist_id);
    }

    public function test_a_deleted_screens_devices_cannot_sign_in_until_it_is_restored(): void
    {
        $screen = Screen::factory()->create();
        $device = Device::factory()->for($screen)->create();
        $token = $device->createToken('device')->plainTextToken;

        $this->actingAs($screen->user)->delete("/screens/{$screen->sqid}")->assertRedirect('/screens');

        $this->assertSoftDeleted($screen);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/screen')->assertUnauthorized();

        $screen->restore();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/screen')->assertOk();
    }

    public function test_deleting_a_screen_for_good_removes_its_devices_and_their_tokens(): void
    {
        $screen = Screen::factory()->create();
        $device = Device::factory()->for($screen)->create();
        $device->createToken('device');

        $screen->forceDelete();

        $this->assertModelMissing($device);
        $this->assertSame(0, PersonalAccessToken::query()->count());
    }

    public function test_a_deleted_screens_slug_stays_reserved(): void
    {
        $user = User::factory()->create();
        Screen::factory()->for($user)->create(['slug' => 'office'])->delete();

        $this->actingAs($user)->post('/screens', $this->input(['name' => 'Office']))->assertSessionHasNoErrors();

        $this->assertSame('office-2', $user->screens()->sole()->slug);
    }

    public function test_other_users_screens_cannot_be_edited_or_deleted(): void
    {
        $screen = Screen::factory()->create(['name' => 'Theirs']);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get("/screens/{$screen->sqid}/edit")->assertForbidden();
        $this->actingAs($intruder)->put("/screens/{$screen->sqid}", $this->input(['name' => 'Mine now']))->assertForbidden();
        $this->actingAs($intruder)->delete("/screens/{$screen->sqid}")->assertForbidden();

        $this->assertSame('Theirs', $screen->refresh()->name);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        return [
            'name' => 'Office',
            'width_px' => 256,
            'height_px' => 64,
            'timezone' => 'America/New_York',
            'brightness' => 40,
            'clock_24h' => true,
            'allow_interruptions' => true,
            'playlist_id' => '',
            ...$overrides,
        ];
    }
}
