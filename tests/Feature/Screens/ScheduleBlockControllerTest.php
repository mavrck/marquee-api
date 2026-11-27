<?php

declare(strict_types=1);

namespace Tests\Feature\Screens;

use App\Models\Playlist;
use App\Models\ScheduleBlock;
use App\Models\Screen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class ScheduleBlockControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_block_can_be_added_with_a_playlist_and_a_brightness(): void
    {
        $screen = Screen::factory()->create();
        $night = Playlist::factory()->for($screen->user)->create();

        $this->actingAs($screen->user)
            ->from("/screens/{$screen->sqid}/edit")
            ->post("/screens/{$screen->sqid}/schedule", [
                'days' => [5, 1, 2, 3, 4],
                'starts_at' => '22:00',
                'ends_at' => '06:30',
                'playlist_id' => $night->sqid,
                'brightness' => 10,
            ])
            ->assertRedirect("/screens/{$screen->sqid}/edit")
            ->assertSessionHas('success', 'Added the time block.');

        $block = $screen->scheduleBlocks()->sole();
        $this->assertSame([1, 2, 3, 4, 5], $block->days);
        $this->assertSame('22:00', $block->starts_at);
        $this->assertSame('06:30', $block->ends_at);
        $this->assertTrue($block->playlist->is($night));
        $this->assertSame(10, $block->brightness);
    }

    public function test_a_block_can_change_only_the_brightness(): void
    {
        $screen = Screen::factory()->create();

        $this->actingAs($screen->user)
            ->post("/screens/{$screen->sqid}/schedule", ['days' => [6, 7], 'starts_at' => '23:00', 'ends_at' => '08:00', 'playlist_id' => '', 'brightness' => 0])
            ->assertSessionHasNoErrors();

        $this->assertNull($screen->scheduleBlocks()->sole()->playlist_id);
    }

    public function test_invalid_blocks_are_refused_with_messages_per_field(): void
    {
        $screen = Screen::factory()->create();

        $this->actingAs($screen->user)
            ->post("/screens/{$screen->sqid}/schedule", [
                'days' => [0, 8],
                'starts_at' => '25:00',
                'ends_at' => '25:00',
                'playlist_id' => Playlist::factory()->create()->sqid,
                'brightness' => 300,
            ])
            ->assertSessionHasErrors(['days.0', 'days.1', 'starts_at', 'ends_at', 'playlist_id', 'brightness']);

        $this->assertSame(0, $screen->scheduleBlocks()->count());
    }

    public function test_a_block_that_changes_nothing_is_refused(): void
    {
        $screen = Screen::factory()->create();

        $this->actingAs($screen->user)
            ->post("/screens/{$screen->sqid}/schedule", ['days' => [1], 'starts_at' => '22:00', 'ends_at' => '06:30'])
            ->assertSessionHasErrors(['playlist_id' => 'Choose a playlist, a brightness, or both.']);
    }

    public function test_an_overlapping_block_is_refused(): void
    {
        $screen = Screen::factory()->create();
        ScheduleBlock::factory()->for($screen)->create();

        $this->actingAs($screen->user)
            ->post("/screens/{$screen->sqid}/schedule", ['days' => [3], 'starts_at' => '05:00', 'ends_at' => '07:00', 'brightness' => 50])
            ->assertSessionHasErrors('starts_at');

        $this->assertSame(1, $screen->scheduleBlocks()->count());
    }

    public function test_a_block_can_be_changed_and_removed(): void
    {
        $screen = Screen::factory()->create();
        $block = ScheduleBlock::factory()->for($screen)->create();

        $this->actingAs($screen->user)
            ->put("/screens/{$screen->sqid}/schedule/{$block->sqid}", ['days' => [1, 2, 3, 4, 5, 6, 7], 'starts_at' => '21:30', 'ends_at' => '06:30', 'brightness' => 20])
            ->assertSessionHasNoErrors();

        $this->assertSame('21:30', $block->refresh()->starts_at);
        $this->assertSame(20, $block->brightness);

        $this->actingAs($screen->user)
            ->delete("/screens/{$screen->sqid}/schedule/{$block->sqid}")
            ->assertSessionHas('success', 'Removed the time block.');

        $this->assertModelMissing($block);
    }

    public function test_someone_elses_screen_schedule_cannot_be_changed(): void
    {
        $screen = Screen::factory()->create();
        $block = ScheduleBlock::factory()->for($screen)->create();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->post("/screens/{$screen->sqid}/schedule", ['days' => [1], 'starts_at' => '09:00', 'ends_at' => '10:00', 'brightness' => 10])
            ->assertForbidden();
        $this->actingAs($stranger)->delete("/screens/{$screen->sqid}/schedule/{$block->sqid}")->assertForbidden();

        $this->assertModelExists($block);
    }

    public function test_a_block_is_only_reachable_through_its_own_screen(): void
    {
        $user = User::factory()->create();
        $screen = Screen::factory()->for($user)->create();
        $other = Screen::factory()->for($user)->create();
        $block = ScheduleBlock::factory()->for($other)->create();

        $this->actingAs($user)->delete("/screens/{$screen->sqid}/schedule/{$block->sqid}")->assertNotFound();

        $this->assertModelExists($block);
    }

    public function test_the_screen_page_lists_the_schedule_and_marks_the_block_in_effect(): void
    {
        $screen = Screen::factory()->create(['timezone' => 'America/New_York']);
        $night = ScheduleBlock::factory()->for($screen)->create();
        $morning = ScheduleBlock::factory()->for($screen)->create(['days' => [1], 'starts_at' => '07:00', 'ends_at' => '09:00']);
        // A Tuesday, 23:00 in New York.
        $this->travelTo('2026-12-02 04:00:00');

        $this->actingAs($screen->user)
            ->get("/screens/{$screen->sqid}/edit")
            ->assertInertia(fn (Assert $page) => $page
                ->has('schedule', 2)
                // By first day, then start time.
                ->where('schedule.0.id', $morning->sqid)
                ->where('schedule.0.starts_at', '07:00')
                ->where('schedule.0.active', false)
                ->where('schedule.1.id', $night->sqid)
                ->where('schedule.1.active', true)
                ->where('schedule.1.brightness', 10)
                ->where('schedule.1.playlist_id', null));
    }
}
