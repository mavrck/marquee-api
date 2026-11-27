<?php

declare(strict_types=1);

namespace Tests\Feature\Screens;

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

    public function test_a_message_can_be_sent_to_a_screen(): void
    {
        $this->freezeSecond();
        $screen = Screen::factory()->create(['name' => 'Office']);

        $this->actingAs($screen->user)
            ->from("/screens/{$screen->sqid}/edit")
            ->post("/screens/{$screen->sqid}/interruptions", [
                'title' => 'Fire drill',
                'message' => '  ',
                'color' => '#ff3b30',
                'duration_s' => 15,
                'repeat_every_s' => 600,
                'expires_in_minutes' => 90,
            ])
            ->assertRedirect("/screens/{$screen->sqid}/edit")
            ->assertSessionHas('success', 'Sent the message to "Office".');

        $interruption = $screen->interruptions()->sole();
        $this->assertSame(InterruptionSource::Manual, $interruption->source);
        $this->assertSame('Fire drill', $interruption->title);
        $this->assertNull($interruption->message, 'A blank message is no message.');
        $this->assertSame('#FF3B30', $interruption->color);
        $this->assertSame(15, $interruption->duration_s);
        $this->assertSame(600, $interruption->repeat_every_s);
        $this->assertTrue($interruption->starts_at->equalTo(now()));
        $this->assertTrue($interruption->expires_at->equalTo(now()->addMinutes(90)));
    }

    public function test_invalid_messages_are_refused(): void
    {
        $screen = Screen::factory()->create();

        $this->actingAs($screen->user)
            ->post("/screens/{$screen->sqid}/interruptions", [
                'title' => str_repeat('x', 33),
                'message' => str_repeat('x', 201),
                'color' => 'red',
                'duration_s' => 1,
                'repeat_every_s' => 10,
                'expires_in_minutes' => 0,
            ])
            ->assertSessionHasErrors(['title', 'message', 'color', 'duration_s', 'repeat_every_s', 'expires_in_minutes']);

        $this->assertSame(0, $screen->interruptions()->count());
    }

    public function test_clearing_expires_it_now(): void
    {
        $this->freezeSecond();
        $interruption = Interruption::factory()->create();
        $screen = $interruption->screen;

        $this->actingAs($screen->user)
            ->delete("/screens/{$screen->sqid}/interruptions/{$interruption->sqid}")
            ->assertSessionHas('success', 'Cleared "Fire drill".');

        $this->assertTrue($interruption->refresh()->expires_at->equalTo(now()));
    }

    public function test_someone_elses_screen_cannot_be_interrupted(): void
    {
        $screen = Screen::factory()->create();
        $interruption = Interruption::factory()->for($screen)->create();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->post("/screens/{$screen->sqid}/interruptions", ['title' => 'Hi', 'color' => '#FFFFFF', 'duration_s' => 10, 'repeat_every_s' => 300, 'expires_in_minutes' => 10])
            ->assertForbidden();
        $this->actingAs($stranger)->delete("/screens/{$screen->sqid}/interruptions/{$interruption->sqid}")->assertForbidden();

        $this->assertSame(1, $screen->interruptions()->count());
    }

    public function test_the_screen_page_lists_whats_interrupting_now(): void
    {
        $screen = Screen::factory()->create();
        $active = Interruption::factory()->for($screen)->create();
        Interruption::factory()->for($screen)->create(['expires_at' => now()->subMinute()]);

        $this->actingAs($screen->user)
            ->get("/screens/{$screen->sqid}/edit")
            ->assertInertia(fn (Assert $page) => $page
                ->has('interruptions', 1)
                ->where('interruptions.0.id', $active->sqid)
                ->where('interruptions.0.source', 'manual')
                ->where('interruptions.0.title', 'Fire drill'));
    }

    public function test_interruptions_expired_over_a_day_ago_are_pruned(): void
    {
        $old = Interruption::factory()->create(['starts_at' => now()->subDays(3), 'expires_at' => now()->subDays(2)]);
        $recent = Interruption::factory()->create(['starts_at' => now()->subHours(3), 'expires_at' => now()->subHours(2)]);

        $this->artisan('model:prune', ['--model' => [Interruption::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }
}
