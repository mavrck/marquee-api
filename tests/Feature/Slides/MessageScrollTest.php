<?php

declare(strict_types=1);

namespace Tests\Feature\Slides;

use App\Models\Device;
use App\Models\Screen;
use App\Models\User;
use App\Services\DeviceService;
use App\Services\PlaylistService;
use App\Services\ScreenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spectator\Spectator;
use Tests\TestCase;

final class MessageScrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_message_slide_can_be_created_with_defaults(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/slides', [
                'name' => 'Welcome',
                'template' => 'message.scroll',
                'settings' => ['title' => '  ', 'text' => 'Visitors please sign in at the front desk.'],
            ])
            ->assertRedirect('/slides');

        $slide = $user->slides()->sole();
        $this->assertSame('message.scroll', $slide->template);
        $this->assertNull($slide->settings['title'], 'A blank title is no title.');
        $this->assertSame('#FFFFFF', $slide->settings['text_color']);
        $this->assertSame(40, $slide->settings['speed_px_s']);
    }

    public function test_the_message_is_required_and_limited(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/slides', [
                'name' => 'Too much',
                'template' => 'message.scroll',
                'settings' => ['title' => str_repeat('x', 25), 'text' => '', 'text_color' => 'white', 'speed_px_s' => 500],
            ])
            ->assertSessionHasErrors(['settings.title', 'settings.text', 'settings.text_color', 'settings.speed_px_s']);
    }

    public function test_the_device_gets_the_text_as_content_and_the_look_as_settings(): void
    {
        Spectator::using('openapi.yaml');
        $screen = Screen::factory()->create();
        $user = $screen->user;

        $this->actingAs($user)->post('/slides', [
            'name' => 'Cafe',
            'template' => 'message.scroll',
            'settings' => ['title' => 'Café', 'text' => 'Today’s soup: crème du barry — €4', 'speed_px_s' => 60],
        ]);
        $playlists = app(PlaylistService::class);
        $playlist = $playlists->create($user, 'Lobby');
        $item = $playlists->appendSlide($playlist, $user->slides()->sole(), 30);
        app(ScreenService::class)->assignPlaylist($screen, $playlist);
        $token = app(DeviceService::class)->issueToken(Device::factory()->for($screen)->create());

        $this->withToken($token)->getJson('/api/v1/screen/playlist')
            ->assertValidResponse(200)
            ->assertJsonPath('included.1.attributes.template', 'message.scroll')
            ->assertJsonPath('included.1.attributes.settings.text_color', '#FFFFFF')
            ->assertJsonPath('included.1.attributes.settings.title_color', '#FFAA28')
            ->assertJsonPath('included.1.attributes.settings.speed_px_s', 60)
            ->assertJsonMissingPath('included.1.attributes.settings.text');

        $this->withToken($token)->getJson("/api/v1/screen/views/{$item->sqid}")
            ->assertValidResponse(200)
            ->assertJsonPath('data.attributes.status', 'ok')
            ->assertJsonPath('data.attributes.content', ['title' => 'Cafe', 'text' => "Today's soup: creme du barry - EUR4"]);
    }
}
