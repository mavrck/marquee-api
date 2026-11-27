<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Playlist;
use App\Models\Screen;
use App\Models\Slide;
use App\Models\User;
use App\Services\PlaylistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class PlaylistServiceTest extends TestCase
{
    use RefreshDatabase;

    private PlaylistService $playlists;

    protected function setUp(): void
    {
        parent::setUp();
        $this->playlists = app(PlaylistService::class);
    }

    public function test_slides_are_appended_in_order_and_can_repeat(): void
    {
        $owner = User::factory()->create();
        $playlist = $this->playlists->create($owner, 'Everyday');
        $weather = Slide::factory()->for($owner)->create(['name' => 'Weather']);
        $news = Slide::factory()->for($owner)->create(['name' => 'News']);

        $this->playlists->appendSlide($playlist, $weather, 30);
        $this->playlists->appendSlide($playlist, $news, 120);
        $this->playlists->appendSlide($playlist, $weather, 30);

        $items = $playlist->items()->with('slide')->get();
        $this->assertSame([1, 2, 3], $items->pluck('position')->all());
        $this->assertSame(['Weather', 'News', 'Weather'], $items->pluck('slide.name')->all());
        $this->assertSame(180, $playlist->totalDurationS());
    }

    public function test_another_users_slide_cannot_be_added(): void
    {
        $playlist = Playlist::factory()->create();
        $slide = Slide::factory()->create();

        $this->expectException(ValidationException::class);

        $this->playlists->appendSlide($playlist, $slide, 30);
    }

    public function test_the_duration_must_be_positive(): void
    {
        $playlist = Playlist::factory()->create();
        $slide = Slide::factory()->for($playlist->user)->create();

        $this->expectException(ValidationException::class);

        $this->playlists->appendSlide($playlist, $slide, 0);
    }

    public function test_a_slide_cannot_be_added_when_a_screen_using_the_playlist_cannot_draw_it(): void
    {
        $owner = User::factory()->create();
        $playlist = Playlist::factory()->for($owner)->create();
        Screen::factory()->for($owner)->size(64, 32)->create(['playlist_id' => $playlist->id]);
        $slide = Slide::factory()->for($owner)->create();

        $this->expectException(ValidationException::class);

        $this->playlists->appendSlide($playlist, $slide, 30);
    }
}
