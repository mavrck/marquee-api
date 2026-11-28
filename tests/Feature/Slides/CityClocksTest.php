<?php

declare(strict_types=1);

namespace Tests\Feature\Slides;

use App\Models\Device;
use App\Models\Screen;
use App\Models\User;
use App\Services\DeviceService;
use App\Services\PlaylistService;
use App\Services\ScreenService;
use App\Services\SlideService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spectator\Spectator;
use Tests\TestCase;

final class CityClocksTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_city_clocks_slide_can_be_created(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/slides', [
                'name' => 'World clocks',
                'template' => 'clock.cities',
                'settings' => ['style' => 'analog', 'cities' => [
                    ['name' => ' London ', 'timezone' => 'Europe/London'],
                    ['name' => 'Tokyo', 'timezone' => 'Asia/Tokyo'],
                ]],
            ])
            ->assertRedirect('/slides');

        $slide = $user->slides()->sole();
        $this->assertSame('analog', $slide->settings['style']);
        // Compared by value: MySQL's JSON column reorders keys.
        $this->assertEquals([['name' => 'London', 'timezone' => 'Europe/London'], ['name' => 'Tokyo', 'timezone' => 'Asia/Tokyo']], $slide->settings['cities']);
        $this->assertSame('London, Tokyo · analog', $slide->templateDefinition()->summary($slide->settings));
    }

    public function test_one_to_four_named_cities_with_real_time_zones(): void
    {
        $city = fn (int $n): array => ['name' => "City {$n}", 'timezone' => 'UTC'];

        $this->actingAs(User::factory()->create())
            ->post('/slides', ['name' => 'Bad', 'template' => 'clock.cities', 'settings' => ['style' => 'sundial', 'cities' => [
                ['name' => '', 'timezone' => 'Mars/Olympus'],
                ['name' => str_repeat('x', 13), 'timezone' => 'Europe/Paris'],
            ]]])
            ->assertSessionHasErrors(['settings.style', 'settings.cities.0.name', 'settings.cities.0.timezone', 'settings.cities.1.name']);

        $this->actingAs(User::factory()->create())
            ->post('/slides', ['name' => 'None', 'template' => 'clock.cities', 'settings' => ['cities' => []]])
            ->assertSessionHasErrors('settings.cities');

        $this->actingAs(User::factory()->create())
            ->post('/slides', ['name' => 'Five', 'template' => 'clock.cities', 'settings' => ['cities' => array_map($city, range(1, 5))]])
            ->assertSessionHasErrors('settings.cities');
    }

    public function test_the_form_gets_the_time_zones(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/slides/create?template=clock.cities')
            ->assertInertia(fn (Assert $page) => $page
                ->where('template.key', 'clock.cities')
                ->where('settings.style', 'digital')
                ->has('timezones'));
    }

    public function test_the_device_gets_each_citys_zone_and_the_style(): void
    {
        Spectator::using('openapi.yaml');
        // Summer: London is on daylight saving time (UTC+1).
        $this->travelTo('2026-07-01 12:00:00');
        $screen = Screen::factory()->create();
        $slide = app(SlideService::class)->create($screen->user, 'World', 'clock.cities', [
            'style' => 'analog',
            'cities' => [['name' => 'London', 'timezone' => 'Europe/London'], ['name' => 'São Paulo', 'timezone' => 'America/Sao_Paulo']],
        ]);
        $playlists = app(PlaylistService::class);
        $playlist = $playlists->create($screen->user, 'Lobby');
        $item = $playlists->appendSlide($playlist, $slide, 15);
        app(ScreenService::class)->assignPlaylist($screen, $playlist);
        $token = app(DeviceService::class)->issueToken(Device::factory()->for($screen)->create());

        $this->withToken($token)->getJson('/api/v1/screen/playlist')
            ->assertValidResponse(200)
            ->assertJsonPath('included.1.attributes.settings', ['style' => 'analog']);

        $this->withToken($token)->getJson("/api/v1/screen/views/{$item->sqid}")
            ->assertValidResponse(200)
            ->assertJsonPath('data.attributes.content.cities.0.name', 'London')
            ->assertJsonPath('data.attributes.content.cities.0.timezone', 'Europe/London')
            ->assertJsonPath('data.attributes.content.cities.0.timezone_posix', 'GMT0BST,M3.5.0/1,M10.5.0')
            ->assertJsonPath('data.attributes.content.cities.0.utc_offset_s', 3600)
            ->assertJsonPath('data.attributes.content.cities.1.name', 'Sao Paulo')
            ->assertJsonPath('data.attributes.content.cities.1.utc_offset_s', -10800);
    }
}
