<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Device;
use App\Models\NewsSource;
use App\Models\Playlist;
use App\Models\ScheduleBlock;
use App\Models\Screen;
use App\Models\Slide;
use App\Services\DeviceService;
use App\Services\PlaylistService;
use App\Services\ScreenService;
use App\Services\SlideService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spectator\Spectator;
use Tests\TestCase;

final class ScreenPlaylistControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Every request and response here must match the API contract.
        Spectator::using('openapi.yaml');
    }

    public function test_it_returns_the_screens_playlist_with_the_screen_and_items_included(): void
    {
        [$device, $token, $playlist] = $this->setUpScreen();

        $response = $this->withToken($token)->getJson('/api/v1/screen/playlist')->assertValidRequest()->assertValidResponse()
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('data.type', 'playlists')
            ->assertJsonPath('data.id', $playlist->sqid)
            ->assertJsonPath('data.attributes.schema', 1)
            ->assertJsonPath('data.attributes.max_stale_s', 1800)
            ->assertJsonPath('data.attributes.loop_s', 150)
            ->assertJsonPath('data.relationships.screen.data.id', $device->screen->sqid)
            ->assertJsonCount(2, 'data.relationships.items.data')
            ->assertJsonPath('included.0.type', 'screens')
            ->assertJsonPath('included.0.attributes.width_px', 256)
            ->assertJsonPath('included.0.attributes.timezone_posix', 'EST5EDT,M3.2.0,M11.1.0')
            ->assertJsonPath('included.1.type', 'playlist_items')
            ->assertJsonPath('included.1.attributes.template', 'weather.today')
            ->assertJsonPath('included.1.attributes.duration_s', 30)
            ->assertJsonPath('included.2.attributes.template', 'news.headlines');

        $itemId = $response->json('data.relationships.items.data.0.id');
        $response->assertJsonPath('included.1.links.data', "/api/v1/screen/views/{$itemId}");
        $this->assertArrayNotHasKey('server_time', $response->json('data.attributes'), 'Devices use the Date header.');
        $response->assertHeader('Date');
    }

    public function test_a_schedule_block_swaps_in_its_playlist_and_brightness(): void
    {
        [$device, $token, $playlist] = $this->setUpScreen();
        $screen = $device->screen;
        $night = Playlist::factory()->for($screen->user)->create(['name' => 'Night']);
        ScheduleBlock::factory()->for($screen)->create([
            'days' => [1, 2, 3, 4, 5, 6, 7], 'starts_at' => '22:00', 'ends_at' => '06:30', 'playlist_id' => $night->id, 'brightness' => 5,
        ]);

        // 23:00 in New York.
        $this->travelTo('2026-12-01 04:00:00');
        $this->withToken($token)->getJson('/api/v1/screen/playlist')->assertValidResponse()
            ->assertOk()
            ->assertJsonPath('data.id', $night->sqid)
            ->assertJsonPath('included.0.attributes.brightness', 5);

        $this->withToken($token)->getJson('/api/v1/screen')->assertJsonPath('data.attributes.brightness', 5);

        // 12:00 in New York.
        $this->travelTo('2026-12-01 17:00:00');
        $this->withToken($token)->getJson('/api/v1/screen/playlist')
            ->assertJsonPath('data.id', $playlist->sqid)
            ->assertJsonPath('included.0.attributes.brightness', $screen->brightness);

        $this->withToken($token)->getJson('/api/v1/screen')->assertJsonPath('data.attributes.brightness', $screen->brightness);
    }

    public function test_only_device_settings_are_sent_never_server_config(): void
    {
        [, $token] = $this->setUpScreen();

        $settings = $this->withToken($token)->getJson('/api/v1/screen/playlist')->assertValidRequest()->assertValidResponse()->json('included.1.attributes.settings');

        $this->assertSame('#FFAA28', $settings['accent_day']);
        $this->assertArrayNotHasKey('location', $settings);
        $this->assertArrayNotHasKey('units', $settings);
    }

    public function test_items_the_firmware_cannot_draw_are_left_out(): void
    {
        [, $token] = $this->setUpScreen();

        $this->withToken($token)
            ->withHeader('X-Matrix-Templates', 'weather.today@1, weather.forecast@1, news.headlines@2')
            ->getJson('/api/v1/screen/playlist')->assertValidRequest()->assertValidResponse()
            ->assertJsonCount(1, 'data.relationships.items.data')
            ->assertJsonPath('data.attributes.loop_s', 30);
    }

    public function test_a_screen_without_a_playlist_gets_null_data(): void
    {
        $device = Device::factory()->create();
        $token = app(DeviceService::class)->issueToken($device);

        $this->withToken($token)->getJson('/api/v1/screen/playlist')->assertValidRequest()->assertValidResponse()
            ->assertOk()
            ->assertJsonPath('data', null)
            ->assertJsonPath('meta.reason', 'This screen has no playlist yet.');
    }

    public function test_an_unchanged_playlist_answers_304(): void
    {
        [, $token] = $this->setUpScreen();

        $etag = $this->withToken($token)->getJson('/api/v1/screen/playlist')->assertValidRequest()->assertValidResponse()->headers->get('ETag');
        $this->assertNotNull($etag);

        $this->withToken($token)->withHeader('If-None-Match', $etag)->get('/api/v1/screen/playlist')->assertValidResponse(304);
    }

    public function test_each_device_is_rate_limited_with_a_json_api_429(): void
    {
        config(['marquee.api.requests_per_minute' => 2]);
        [, $token] = $this->setUpScreen();
        $other = Device::factory()->create();
        $otherToken = app(DeviceService::class)->issueToken($other);

        $this->withToken($token)->getJson('/api/v1/screen/playlist')->assertOk();
        $this->withToken($token)->getJson('/api/v1/screen/playlist')->assertOk();

        $this->withToken($token)->getJson('/api/v1/screen/playlist')
            ->assertValidResponse(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('errors.0.status', '429');

        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/v1/screen/playlist')->assertOk();
    }

    public function test_a_token_is_required(): void
    {
        $this->getJson('/api/v1/screen/playlist')->assertValidRequest()->assertValidResponse()->assertUnauthorized();
    }

    /**
     * A 256×64 screen running a playlist of a weather slide (30 s) and a news slide (120 s).
     *
     * @return array{Device, string, Playlist}
     */
    private function setUpScreen(): array
    {
        $screen = Screen::factory()->create(['timezone' => 'America/New_York']);
        $owner = $screen->user;
        $source = NewsSource::factory()->for($owner)->create();
        $weather = Slide::factory()->for($owner)->create();
        $news = app(SlideService::class)->create($owner, 'News', 'news.headlines', ['news_source_ids' => [$source->id]]);
        $playlists = app(PlaylistService::class);
        $playlist = $playlists->create($owner, 'Everyday');
        $playlists->appendSlide($playlist, $weather, 30);
        $playlists->appendSlide($playlist, $news, 120);
        app(ScreenService::class)->assignPlaylist($screen, $playlist);
        $device = Device::factory()->for($screen)->create();

        return [$device, app(DeviceService::class)->issueToken($device), $playlist];
    }
}
