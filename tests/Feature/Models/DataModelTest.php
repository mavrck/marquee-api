<?php

declare(strict_types=1);

namespace Tests\Feature\Models;

use App\Models\Device;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DataModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_playlist_leaves_its_screens_without_one(): void
    {
        $playlist = Playlist::factory()->create();
        $screen = Screen::factory()->for($playlist->user)->create(['playlist_id' => $playlist->id]);

        $playlist->delete();

        $this->assertNull($screen->refresh()->playlist_id);
    }

    public function test_deleting_a_slide_removes_it_from_playlists(): void
    {
        $item = PlaylistItem::factory()->create();

        $item->slide->delete();

        $this->assertModelMissing($item);
    }

    public function test_deleting_a_user_deletes_everything_they_own(): void
    {
        $item = PlaylistItem::factory()->create();
        $owner = $item->playlist->user;
        $screen = Screen::factory()->for($owner)->create(['playlist_id' => $item->playlist_id]);
        Device::factory()->for($screen)->create();

        $owner->delete();

        foreach (['screens', 'devices', 'playlists', 'playlist_items', 'slides'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_the_seeder_builds_a_working_demo_and_can_run_twice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $screen = $user->screens()->sole();

        $this->assertSame('Everyday', $screen->playlist?->name);
        $this->assertSame(
            ['weather.today', 'news.headlines', 'weather.forecast'],
            $screen->playlist->items()->with('slide')->get()->pluck('slide.template')->all(),
        );
        $this->assertSame(170, $screen->playlist->totalDurationS());
        $this->assertSame(3, $user->newsSources()->count());
        $this->assertSame('Office display', $screen->devices()->sole()->name);
    }
}
