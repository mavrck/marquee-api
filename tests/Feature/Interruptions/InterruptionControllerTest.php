<?php

declare(strict_types=1);

namespace Tests\Feature\Interruptions;

use App\Enums\InterruptionLevel;
use App\Enums\InterruptionSource;
use App\Models\Interruption;
use App\Models\Screen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class InterruptionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_message_can_go_to_all_screens(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/interruptions', $this->input(['message' => '  ', 'expires_at' => now()->addMinutes(90)->toIso8601String()]))
            ->assertRedirect('/interruptions')
            ->assertSessionHas('success', 'Sent "Fire drill".');

        $interruption = $user->interruptions()->sole();
        $this->assertSame(InterruptionSource::Manual, $interruption->source);
        $this->assertSame(InterruptionLevel::Warning, $interruption->level);
        $this->assertTrue($interruption->all_screens);
        $this->assertNull($interruption->message, 'A blank message is no message.');
        $this->assertTrue($interruption->starts_at->equalTo(now()), 'No start means now.');
        $this->assertTrue($interruption->expires_at->equalTo(now()->addMinutes(90)));
    }

    public function test_a_message_can_go_to_chosen_screens_and_start_later(): void
    {
        $user = User::factory()->create();
        [$kitchen, $office] = Screen::factory()->for($user)->count(2)->create()->all();

        $this->actingAs($user)
            ->post('/interruptions', $this->input([
                'all_screens' => false,
                'screen_ids' => [$kitchen->sqid],
                // 09:00 in New York.
                'starts_at' => '2030-01-02T09:00:00-05:00',
                'expires_at' => '2030-01-02T10:00:00-05:00',
            ]))
            ->assertSessionHasNoErrors();

        $interruption = $user->interruptions()->sole();
        $this->assertFalse($interruption->all_screens);
        $this->assertSame([$kitchen->id], $interruption->screens()->pluck('screens.id')->all());
        $this->assertSame('2030-01-02 14:00:00', $interruption->starts_at->utc()->format('Y-m-d H:i:s'), 'Stored in UTC.');
        $this->assertFalse($interruption->screens->contains($office));
    }

    public function test_specific_screens_must_be_chosen_and_be_your_own(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/interruptions', $this->input(['all_screens' => false, 'screen_ids' => []]))
            ->assertSessionHasErrors(['screen_ids' => 'Choose at least one screen, or show it on all screens.']);

        $this->actingAs($user)
            ->post('/interruptions', $this->input(['all_screens' => false, 'screen_ids' => [Screen::factory()->create()->sqid]]))
            ->assertSessionHasErrors(['screen_ids' => 'Choose from your own screens.']);

        $this->assertSame(0, Interruption::query()->count());
    }

    public function test_invalid_messages_are_refused(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/interruptions', [
                'title' => str_repeat('x', 33),
                'message' => str_repeat('x', 201),
                'level' => 'panic',
                'duration_s' => 1,
                'repeat_every_s' => 10,
                'starts_at' => 'soon',
                'expires_at' => now()->subMinute()->toIso8601String(),
                'all_screens' => true,
            ])
            ->assertSessionHasErrors(['title', 'message', 'level', 'duration_s', 'repeat_every_s', 'starts_at', 'expires_at']);
    }

    public function test_it_has_to_stop_after_it_starts(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/interruptions', $this->input(['starts_at' => now()->addHours(3)->toIso8601String(), 'expires_at' => now()->addHour()->toIso8601String()]))
            ->assertSessionHasErrors(['expires_at' => 'It has to stop after it starts.']);
    }

    public function test_a_message_can_be_edited(): void
    {
        $screen = Screen::factory()->create();
        $interruption = Interruption::factory()->for($screen->user)->create();

        $this->actingAs($screen->user)->get("/interruptions/{$interruption->sqid}/edit")
            ->assertInertia(fn (Assert $page) => $page->component('Interruptions/Edit')->where('interruption.id', $interruption->sqid));

        $this->actingAs($screen->user)
            ->put("/interruptions/{$interruption->sqid}", $this->input(['title' => 'Drill over', 'level' => 'info', 'all_screens' => false, 'screen_ids' => [$screen->sqid]]))
            ->assertRedirect('/interruptions');

        $interruption->refresh();
        $this->assertSame('Drill over', $interruption->title);
        $this->assertSame(InterruptionLevel::Info, $interruption->level);
        $this->assertSame([$screen->id], $interruption->screens()->pluck('screens.id')->all());
    }

    public function test_interruptions_from_sources_cannot_be_edited_but_can_be_cleared(): void
    {
        $this->freezeSecond();
        $interruption = Interruption::factory()->create(['source' => InterruptionSource::Weather, 'external_id' => 'urn:1']);

        $this->actingAs($interruption->user)->get("/interruptions/{$interruption->sqid}/edit")->assertRedirect('/interruptions');
        $this->actingAs($interruption->user)
            ->put("/interruptions/{$interruption->sqid}", $this->input())
            ->assertSessionHasErrors('title');

        $this->actingAs($interruption->user)
            ->post("/interruptions/{$interruption->sqid}/clear")
            ->assertSessionHas('success', 'Cleared "Fire drill".');

        $this->assertTrue($interruption->refresh()->expires_at->equalTo(now()));
    }

    public function test_an_interruption_can_be_deleted(): void
    {
        $interruption = Interruption::factory()->create();

        $this->actingAs($interruption->user)->delete("/interruptions/{$interruption->sqid}")->assertSessionHas('success');

        $this->assertModelMissing($interruption);
    }

    public function test_someone_elses_interruptions_are_off_limits(): void
    {
        $interruption = Interruption::factory()->create();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get("/interruptions/{$interruption->sqid}/edit")->assertForbidden();
        $this->actingAs($stranger)->put("/interruptions/{$interruption->sqid}", $this->input())->assertForbidden();
        $this->actingAs($stranger)->post("/interruptions/{$interruption->sqid}/clear")->assertForbidden();
        $this->actingAs($stranger)->delete("/interruptions/{$interruption->sqid}")->assertForbidden();

        $this->assertModelExists($interruption);
    }

    public function test_the_index_lists_now_scheduled_and_ended(): void
    {
        $user = User::factory()->create();
        $now = Interruption::factory()->for($user)->create(['title' => 'Now']);
        $later = Interruption::factory()->for($user)->create(['title' => 'Later', 'starts_at' => now()->addHour(), 'expires_at' => now()->addHours(2)]);
        $ended = Interruption::factory()->for($user)->create(['title' => 'Ended', 'starts_at' => now()->subHours(2), 'expires_at' => now()->subHour()]);
        Interruption::factory()->create(['title' => 'Someone else\'s']);

        $this->actingAs($user)->get('/interruptions')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Interruptions/Index')
                ->where('now.0.id', $now->sqid)
                ->where('now.0.level', 'danger')
                ->where('now.0.color', '#FF3B30')
                ->has('now', 1)
                ->where('scheduled.0.id', $later->sqid)
                ->where('ended.0.id', $ended->sqid));
    }

    public function test_the_create_page_can_preselect_a_screen(): void
    {
        $screen = Screen::factory()->create();

        $this->actingAs($screen->user)->get("/interruptions/create?screen={$screen->sqid}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Interruptions/Create')
                ->where('preselectedScreenId', $screen->sqid)
                ->where('screens.0.id', $screen->sqid)
                ->has('levels', 3));
    }

    public function test_the_screen_page_shows_what_is_interrupting_it(): void
    {
        $screen = Screen::factory()->create();
        $mine = Interruption::factory()->onScreens($screen)->create();
        Interruption::factory()->onScreens(Screen::factory()->for($screen->user)->create())->create();

        $this->actingAs($screen->user)->get("/screens/{$screen->sqid}/edit")
            ->assertInertia(fn (Assert $page) => $page
                ->has('interruptions', 1)
                ->where('interruptions.0.id', $mine->sqid)
                ->where('screen.allow_interruptions', true));
    }

    public function test_interruptions_expired_over_a_day_ago_are_pruned(): void
    {
        $old = Interruption::factory()->create(['starts_at' => now()->subDays(3), 'expires_at' => now()->subDays(2)]);
        $recent = Interruption::factory()->create(['starts_at' => now()->subHours(3), 'expires_at' => now()->subHours(2)]);

        $this->artisan('model:prune', ['--model' => [Interruption::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        return [
            'title' => 'Fire drill',
            'message' => 'Leave by the east stairs.',
            'level' => 'warning',
            'duration_s' => 20,
            'repeat_every_s' => 300,
            'starts_at' => null,
            'expires_at' => now()->addHour()->toIso8601String(),
            'all_screens' => true,
            'screen_ids' => [],
            ...$overrides,
        ];
    }
}
