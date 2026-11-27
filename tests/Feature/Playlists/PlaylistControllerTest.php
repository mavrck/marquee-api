<?php

declare(strict_types=1);

namespace Tests\Feature\Playlists;

use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Models\Slide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class PlaylistControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_screen(): void
    {
        $this->get('/playlists')->assertRedirect('/login');
    }

    public function test_the_index_lists_the_users_playlists_with_counts_time_and_screens(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->for($user)->create(['name' => 'Everyday']);
        PlaylistItem::factory()->for($playlist)->create(['duration_s' => 30]);
        PlaylistItem::factory()->for($playlist)->create(['position' => 2, 'duration_s' => 120]);
        Screen::factory()->for($user)->create(['name' => 'Office', 'playlist_id' => $playlist->id]);
        Playlist::factory()->for($user)->create(['name' => 'Empty']);
        Playlist::factory()->create(['name' => 'Someone else\'s']);

        $this->actingAs($user)
            ->get('/playlists')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Playlists/Index')
                ->has('playlists', 2)
                ->where('playlists.0.name', 'Empty')
                ->where('playlists.0.item_count', 0)
                ->where('playlists.0.total_duration_s', 0)
                ->where('playlists.1.id', $playlist->sqid)
                ->where('playlists.1.item_count', 2)
                ->where('playlists.1.total_duration_s', 150)
                ->where('playlists.1.screens', ['Office']));
    }

    public function test_creating_a_playlist_opens_its_editor(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/playlists', ['name' => 'Mornings']);

        $playlist = $user->playlists()->sole();
        $response->assertRedirect("/playlists/{$playlist->sqid}/edit");
        $this->assertSame('Mornings', $playlist->name);
    }

    public function test_the_editor_shows_items_the_screens_using_it_and_the_slides_to_add(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->for($user)->create();
        $item = PlaylistItem::factory()->for($playlist)->create(['duration_s' => 45]);
        Screen::factory()->for($user)->size(128, 128)->create(['name' => 'Square', 'playlist_id' => $playlist->id]);
        Slide::factory()->create(['name' => 'Someone else\'s']);

        $this->actingAs($user)
            ->get("/playlists/{$playlist->sqid}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Playlists/Edit')
                ->where('playlist.items.0.id', $item->sqid)
                ->where('playlist.items.0.slide_id', $item->slide->sqid)
                ->where('playlist.items.0.duration_s', 45)
                ->where('playlist.screens.0.size', '128 × 128')
                ->has('slides', 1)
                ->where('slides.0.id', $item->slide->sqid)
                ->where('defaultDurationS', 30));
    }

    public function test_saving_reorders_updates_adds_and_removes_items(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->for($user)->create(['name' => 'Old name']);
        [$a, $b, $c] = Slide::factory()->for($user)->count(3)->sequence(['name' => 'A'], ['name' => 'B'], ['name' => 'C'])->create()->all();
        $itemA = $playlist->items()->create(['slide_id' => $a->id, 'position' => 1, 'duration_s' => 10]);
        $itemB = $playlist->items()->create(['slide_id' => $b->id, 'position' => 2, 'duration_s' => 20]);

        $this->actingAs($user)
            ->put("/playlists/{$playlist->sqid}", [
                'name' => 'New name',
                'items' => [
                    ['id' => null, 'slide_id' => $c->sqid, 'duration_s' => 5],
                    ['id' => $itemB->sqid, 'slide_id' => $b->sqid, 'duration_s' => 25],
                    ['id' => null, 'slide_id' => $b->sqid, 'duration_s' => 15],
                ],
            ])
            ->assertRedirect("/playlists/{$playlist->sqid}/edit")
            ->assertSessionHasNoErrors();

        $items = $playlist->refresh()->items()->with('slide')->get();
        $this->assertSame('New name', $playlist->name);
        $this->assertSame(['C', 'B', 'B'], $items->pluck('slide.name')->all());
        $this->assertSame([1, 2, 3], $items->pluck('position')->all());
        $this->assertSame([5, 25, 15], $items->pluck('duration_s')->all());
        $this->assertSame($itemB->id, $items[1]->id, 'Existing items are kept, not recreated.');
        $this->assertModelMissing($itemA);
    }

    public function test_a_playlist_can_be_emptied(): void
    {
        $item = PlaylistItem::factory()->create();
        $playlist = $item->playlist;

        $this->actingAs($playlist->user)
            ->put("/playlists/{$playlist->sqid}", ['name' => $playlist->name, 'items' => []])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $playlist->items()->count());
    }

    public function test_invalid_items_are_reported_per_row_and_nothing_is_saved(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->for($user)->create(['name' => 'Keep me']);
        $mine = Slide::factory()->for($user)->create();
        $theirs = Slide::factory()->create();
        $theirItem = PlaylistItem::factory()->create();

        $this->actingAs($user)
            ->put("/playlists/{$playlist->sqid}", [
                'name' => 'Changed',
                'items' => [
                    ['id' => null, 'slide_id' => $mine->sqid, 'duration_s' => 30],
                    ['id' => null, 'slide_id' => $theirs->sqid, 'duration_s' => 30],
                    ['id' => $theirItem->sqid, 'slide_id' => $mine->sqid, 'duration_s' => 30],
                ],
            ])
            ->assertSessionHasErrors(['items.1.slide_id', 'items.2.id']);

        $this->assertSame('Keep me', $playlist->refresh()->name);
        $this->assertSame(0, $playlist->items()->count());
    }

    public function test_durations_must_be_in_range(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->for($user)->create();
        $slide = Slide::factory()->for($user)->create();

        $this->actingAs($user)
            ->put("/playlists/{$playlist->sqid}", [
                'name' => $playlist->name,
                'items' => [
                    ['id' => null, 'slide_id' => $slide->sqid, 'duration_s' => 0],
                    ['id' => null, 'slide_id' => $slide->sqid, 'duration_s' => 3601],
                ],
            ])
            ->assertSessionHasErrors(['items.0.duration_s', 'items.1.duration_s']);
    }

    public function test_slides_can_be_added_whatever_size_the_screens_using_it_are(): void
    {
        $user = User::factory()->create();
        $playlist = Playlist::factory()->for($user)->create();
        Screen::factory()->for($user)->size(64, 32)->create(['playlist_id' => $playlist->id]);
        $slide = Slide::factory()->for($user)->create();

        $this->actingAs($user)
            ->put("/playlists/{$playlist->sqid}", [
                'name' => $playlist->name,
                'items' => [['id' => null, 'slide_id' => $slide->sqid, 'duration_s' => 30]],
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue($playlist->items()->sole()->slide->is($slide));
    }

    public function test_deleting_a_playlist_leaves_its_screens_without_one(): void
    {
        $playlist = Playlist::factory()->create();
        $screen = Screen::factory()->for($playlist->user)->create(['playlist_id' => $playlist->id]);

        $this->actingAs($playlist->user)->delete("/playlists/{$playlist->sqid}")->assertRedirect('/playlists');

        $this->assertModelMissing($playlist);
        $this->assertNull($screen->refresh()->playlist_id);
    }

    public function test_other_users_playlists_cannot_be_edited_or_deleted(): void
    {
        $playlist = Playlist::factory()->create(['name' => 'Theirs']);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get("/playlists/{$playlist->sqid}/edit")->assertForbidden();
        $this->actingAs($intruder)->put("/playlists/{$playlist->sqid}", ['name' => 'Mine now', 'items' => []])->assertForbidden();
        $this->actingAs($intruder)->delete("/playlists/{$playlist->sqid}")->assertForbidden();

        $this->assertSame('Theirs', $playlist->refresh()->name);
    }
}
