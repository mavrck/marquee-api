<?php

declare(strict_types=1);

namespace Tests\Feature\Interruptions;

use App\Enums\InterruptionLevel;
use App\Enums\InterruptionSource;
use App\Models\CalendarSource;
use App\Models\Interruption;
use App\Models\Screen;
use App\Models\User;
use App\Services\InterruptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class CalendarSourcesTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = 'https://calendar.example.com/team.ics';

    /**
     * What the fake calendar server answers; tests change it between runs.
     *
     * @var array{body: string, status: int}
     */
    private array $calendarAnswer;

    protected function setUp(): void
    {
        parent::setUp();

        // Tuesday 1 December 2026, 13:00 in New York: the design review is at 14:00, and
        // Wednesday's standup (moved to 10:00) is within the next 24 hours.
        $this->travelTo('2026-12-01 18:00:00');
        $this->calendarAnswer = ['body' => $this->fixture('calendars/team.ics'), 'status' => 200];
        Http::fake(['calendar.example.com/*' => fn () => Http::response($this->calendarAnswer['body'], $this->calendarAnswer['status'], ['Content-Type' => 'text/calendar'])]);
    }

    public function test_adding_a_calendar_schedules_its_upcoming_events(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/calendar-sources', $this->input())
            ->assertRedirect('/interruptions')
            ->assertSessionHas('success', 'Added the calendar "Team calendar".');

        $source = $user->calendarSources()->sole();
        $this->assertNull($source->last_error);
        $this->assertSame(['Design review - Cafe', 'Team standup (moved)'], $source->interruptions()->orderBy('starts_at')->pluck('title')->all());

        $review = $source->interruptions()->orderBy('starts_at')->first();
        $this->assertSame(InterruptionSource::Calendar, $review->source);
        $this->assertSame(InterruptionLevel::Info, $review->level);
        $this->assertSame('Starts at 2:00PM', $review->message);
        $this->assertSame('2026-12-01 18:50:00', $review->starts_at->utc()->format('Y-m-d H:i:s'), 'Ten minutes before.');
        $this->assertSame('2026-12-01 19:00:00', $review->expires_at->utc()->format('Y-m-d H:i:s'), 'Until it starts.');
        $this->assertSame(200, $review->repeat_every_s, 'About three showings in ten minutes.');

        Http::assertSent(fn (Request $request): bool => $request->url() === self::URL);
    }

    public function test_webcal_links_are_fetched_over_https(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/calendar-sources', $this->input(['ics_url' => 'webcal://calendar.example.com/team.ics']))
            ->assertSessionHasNoErrors();

        Http::assertSent(fn (Request $request): bool => $request->url() === self::URL);
    }

    public function test_a_link_that_is_not_a_calendar_is_refused(): void
    {
        $this->calendarAnswer = ['body' => '<html>Sign in</html>', 'status' => 200];
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/calendar-sources', $this->input())
            ->assertSessionHasErrors(['ics_url' => 'That link isn\'t an ICS calendar. Use the calendar\'s "secret address in iCal format" or "ICS" link.']);

        $this->assertSame(0, $user->calendarSources()->count());
    }

    public function test_a_private_address_is_refused(): void
    {
        $this->dns->hosts['calendar.example.com'] = ['10.0.0.5'];

        $this->actingAs(User::factory()->create())
            ->post('/calendar-sources', $this->input())
            ->assertSessionHasErrors('ics_url');

        Http::assertNothingSent();
    }

    public function test_events_show_on_the_chosen_screens_with_the_chosen_level(): void
    {
        $user = User::factory()->create();
        [$lobby, $office] = Screen::factory()->for($user)->count(2)->create()->all();

        $this->actingAs($user)
            ->post('/calendar-sources', $this->input(['all_screens' => false, 'screen_ids' => [$office->sqid], 'level' => 'warning']))
            ->assertSessionHasNoErrors();

        $this->travelTo('2026-12-01 18:55:00');
        $showing = app(InterruptionService::class)->activeForScreen($office, now());
        $this->assertSame(['Design review - Cafe'], $showing->pluck('title')->all());
        $this->assertSame(InterruptionLevel::Warning, $showing->first()->level);
        $this->assertCount(0, app(InterruptionService::class)->activeForScreen($lobby, now()));
    }

    public function test_a_removed_event_stops_and_a_cleared_one_stays_cleared(): void
    {
        $source = CalendarSource::factory()->create();
        $this->artisan('calendars:sync')->expectsOutputToContain('Read 1 calendar.')->assertSuccessful();
        $standup = $source->interruptions()->where('title', 'Team standup (moved)')->sole();
        app(InterruptionService::class)->clear($standup);

        $this->calendarAnswer['body'] = str_replace("UID:review@example.com\n", "UID:review@example.com\nSTATUS:CANCELLED\n", $this->fixture('calendars/team.ics'));
        $this->artisan('calendars:sync')->assertSuccessful();

        $this->assertTrue($source->interruptions()->where('title', 'Design review - Cafe')->sole()->expires_at->equalTo(now()), 'Cancelled: ended now.');
        $this->assertTrue($standup->refresh()->expires_at->equalTo(now()), 'Still cleared.');
    }

    public function test_an_unreadable_calendar_keeps_what_is_scheduled_and_records_the_error(): void
    {
        $source = CalendarSource::factory()->create();
        $this->artisan('calendars:sync')->assertSuccessful();

        $this->calendarAnswer = ['body' => 'Gone', 'status' => 404];
        $this->artisan('calendars:sync')->expectsOutputToContain('Couldn\'t read 1.')->assertSuccessful();

        $this->assertSame(2, $source->interruptions()->where('expires_at', '>', now())->count());
        $this->assertSame('The calendar answered with HTTP 404.', $source->refresh()->last_error);
    }

    public function test_changing_the_notice_reschedules(): void
    {
        $source = CalendarSource::factory()->create(['lead_minutes' => 10]);
        $this->artisan('calendars:sync')->assertSuccessful();

        $this->actingAs($source->user)
            ->put("/calendar-sources/{$source->sqid}", $this->input(['lead_minutes' => 30]))
            ->assertRedirect('/interruptions');

        $review = $source->interruptions()->where('title', 'Design review - Cafe')->sole();
        $this->assertSame('2026-12-01 18:30:00', $review->starts_at->utc()->format('Y-m-d H:i:s'));
    }

    public function test_deleting_a_calendar_removes_its_interruptions(): void
    {
        $source = CalendarSource::factory()->create();
        $this->artisan('calendars:sync')->assertSuccessful();

        $this->actingAs($source->user)
            ->delete("/calendar-sources/{$source->sqid}")
            ->assertSessionHas('success', 'Deleted the calendar "Team calendar". You can restore it from Recently deleted.');

        $this->assertSame(0, Interruption::query()->count());
    }

    public function test_read_now_fetches_straight_away(): void
    {
        $source = CalendarSource::factory()->create();

        $this->actingAs($source->user)
            ->post("/calendar-sources/{$source->sqid}/refresh")
            ->assertSessionHas('success', 'Read "Team calendar".');

        $this->assertSame(2, $source->interruptions()->count());
    }

    public function test_someone_elses_calendar_is_off_limits(): void
    {
        $source = CalendarSource::factory()->create();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get("/calendar-sources/{$source->sqid}/edit")->assertForbidden();
        $this->actingAs($stranger)->put("/calendar-sources/{$source->sqid}", $this->input())->assertForbidden();
        $this->actingAs($stranger)->post("/calendar-sources/{$source->sqid}/refresh")->assertForbidden();
        $this->actingAs($stranger)->delete("/calendar-sources/{$source->sqid}")->assertForbidden();

        $this->assertModelExists($source);
    }

    public function test_calendars_are_listed_on_the_interruptions_page(): void
    {
        $source = CalendarSource::factory()->create();

        $this->actingAs($source->user)->get('/interruptions')
            ->assertInertia(fn (Assert $page) => $page
                ->where('calendarSources.0.id', $source->sqid)
                ->where('calendarSources.0.lead_minutes', 5));
    }

    public function test_the_command_runs_every_five_minutes(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('php artisan calendars:sync')->assertSuccessful();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        return [
            'name' => 'Team calendar',
            'ics_url' => self::URL,
            'timezone' => 'America/New_York',
            'lead_minutes' => 10,
            'level' => 'info',
            'all_screens' => true,
            'screen_ids' => [],
            ...$overrides,
        ];
    }
}
