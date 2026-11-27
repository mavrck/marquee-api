<?php

declare(strict_types=1);

namespace Tests\Feature\Models;

use App\Models\Device;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Models\Slide;
use App\Models\User;
use App\Services\PlaylistService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DataModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_deleted_playlist_is_hidden_from_its_screens_until_restored(): void
    {
        $playlist = Playlist::factory()->create();
        $screen = Screen::factory()->for($playlist->user)->create(['playlist_id' => $playlist->id]);

        $playlist->delete();
        $this->assertNull($screen->refresh()->playlist, 'Showing nothing while it\'s deleted.');

        $playlist->restore();
        $this->assertTrue($screen->refresh()->playlist->is($playlist), 'Back when it\'s restored.');

        $playlist->forceDelete();
        $this->assertNull($screen->refresh()->playlist_id, 'Gone for good: no playlist.');
    }

    public function test_a_deleted_slide_is_hidden_from_playlists_until_restored(): void
    {
        $item = PlaylistItem::factory()->create();
        $playlist = $item->playlist;

        $item->slide->delete();
        $this->assertSame(0, $playlist->items()->count());

        $item->slide()->withTrashed()->sole()->restore();
        $this->assertSame([$item->id], $playlist->items()->pluck('id')->all());

        $item->slide->forceDelete();
        $this->assertSame(0, PlaylistItem::query()->withoutGlobalScopes()->whereKey($item->id)->count(), 'Gone for good: its items too.');
    }

    public function test_saving_a_playlist_keeps_the_hidden_items_of_deleted_slides(): void
    {
        $item = PlaylistItem::factory()->create();
        $kept = PlaylistItem::factory()->for($item->playlist)->create(['slide_id' => Slide::factory()->for($item->playlist->user)]);
        $item->slide->delete();

        app(PlaylistService::class)->update($item->playlist, 'Renamed', [['id' => $kept->sqid, 'slide_id' => $kept->slide->sqid, 'duration_s' => 30]]);

        $item->slide()->withTrashed()->sole()->restore();
        $this->assertSame(2, $item->playlist->items()->count(), 'Restoring the slide brings its item back.');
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
