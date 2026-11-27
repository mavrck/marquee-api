<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Models\User;
use App\Services\ScreenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ScreenServiceTest extends TestCase
{
    use RefreshDatabase;

    private ScreenService $screens;

    protected function setUp(): void
    {
        parent::setUp();
        $this->screens = app(ScreenService::class);
    }

    public function test_create_stores_a_screen_for_the_owner_with_default_settings(): void
    {
        $owner = User::factory()->create();

        $screen = $this->screens->create($owner, 'Office', 'office', 256, 64, 'America/New_York');

        $this->assertTrue($screen->user->is($owner));
        $this->assertSame(70, $screen->refresh()->brightness);
        $this->assertFalse($screen->clock_24h);
        $this->assertNull($screen->playlist_id);
    }

    public function test_a_playlist_can_be_assigned_and_cleared(): void
    {
        $screen = Screen::factory()->create();
        $playlist = Playlist::factory()->for($screen->user)->create();
        PlaylistItem::factory()->for($playlist)->create();

        $this->screens->assignPlaylist($screen, $playlist);
        $this->assertTrue($screen->refresh()->playlist->is($playlist));

        $this->screens->assignPlaylist($screen, null);
        $this->assertNull($screen->refresh()->playlist_id);
    }

    public function test_another_users_playlist_cannot_be_assigned(): void
    {
        $screen = Screen::factory()->create();
        $playlist = Playlist::factory()->create();

        $this->expectException(ValidationException::class);

        $this->screens->assignPlaylist($screen, $playlist);
    }

    public function test_a_screen_of_any_size_can_show_any_playlist(): void
    {
        $screen = Screen::factory()->size(128, 128)->create();
        $playlist = Playlist::factory()->for($screen->user)->create();
        PlaylistItem::factory()->for($playlist)->create();

        $this->screens->assignPlaylist($screen, $playlist);

        $this->assertSame($playlist->id, $screen->refresh()->playlist_id);
    }
}
