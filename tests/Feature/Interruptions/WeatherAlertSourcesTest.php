<?php

declare(strict_types=1);

namespace Tests\Feature\Interruptions;

use App\Enums\InterruptionLevel;
use App\Enums\InterruptionSource;
use App\Enums\WeatherAlertLevel;
use App\Models\Interruption;
use App\Models\Screen;
use App\Models\User;
use App\Models\WeatherAlertSource;
use App\Services\InterruptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class WeatherAlertSourcesTest extends TestCase
{
    use RefreshDatabase;

    private const string TORNADO = 'urn:oid:2.49.0.1.840.0.tornado.001.1';

    private const string WATCH = 'urn:oid:2.49.0.1.840.0.watch.001.1';

    /**
     * What the fake National Weather Service answers; tests change it between runs.
     *
     * @var array{body: array<string, mixed>|string, status: int}
     */
    private array $nwsAnswer;

    protected function setUp(): void
    {
        parent::setUp();

        // 16:00 in Cincinnati, during the fixture's tornado warning.
        $this->travelTo('2026-11-30 21:00:00');
        $this->nwsAnswer = ['body' => $this->fixture('weather/nws-alerts.json'), 'status' => 200];
        Http::fake(['api.weather.gov/*' => fn () => Http::response($this->nwsAnswer['body'], $this->nwsAnswer['status'], ['Content-Type' => 'application/geo+json'])]);
    }

    public function test_adding_a_source_checks_its_alerts_straight_away(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/weather-alert-sources', $this->input())
            ->assertRedirect('/interruptions')
            ->assertSessionHas('success', 'Added weather alerts for "Cincinnati".');

        $source = $user->weatherAlertSources()->sole();
        $this->assertSame(39.1015, $source->latitude);
        $this->assertNull($source->last_error);
        $this->assertNotNull($source->last_checked_at);

        $interruption = $source->interruptions()->sole();
        $this->assertSame(InterruptionSource::Weather, $interruption->source);
        $this->assertSame(InterruptionLevel::Danger, $interruption->level);
        $this->assertSame($user->id, $interruption->user_id);
        $this->assertTrue($interruption->all_screens);
        $this->assertSame('Tornado Warning', $interruption->title);
        $this->assertStringStartsWith('Tornado Warning issued November 30 at 3:45PM EST', $interruption->message);
        $this->assertSame(120, $interruption->repeat_every_s, 'Extreme alerts come back every two minutes.');
        $this->assertSame('2026-11-30 21:15:00', $interruption->expires_at->utc()->format('Y-m-d H:i:s'), 'NWS times are stored in UTC.');

        Http::assertSent(fn (Request $request): bool => $request['point'] === '39.1015,-84.5125'
            && $request['status'] === 'actual'
            && $request->hasHeader('User-Agent'));
    }

    public function test_a_place_outside_the_us_is_refused(): void
    {
        $this->nwsAnswer = ['body' => ['title' => 'Invalid Parameter', 'detail' => 'Parameter "point" is invalid: out of bounds', 'status' => 400], 'status' => 400];
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/weather-alert-sources', $this->input(['name' => 'Paris', 'latitude' => 48.8566, 'longitude' => 2.3522]))
            ->assertSessionHasErrors(['latitude' => 'The National Weather Service only covers the United States.']);

        $this->assertSame(0, $user->weatherAlertSources()->count());
    }

    public function test_a_source_is_saved_even_when_the_service_is_down(): void
    {
        $this->nwsAnswer = ['body' => 'Service unavailable', 'status' => 503];
        $user = User::factory()->create();

        $this->actingAs($user)->post('/weather-alert-sources', $this->input())->assertSessionHasNoErrors();

        $this->assertSame('The National Weather Service answered with HTTP 503.', $user->weatherAlertSources()->sole()->last_error);
    }

    public function test_alerts_can_go_to_chosen_screens_only(): void
    {
        $user = User::factory()->create();
        [$kitchen, $office] = Screen::factory()->for($user)->count(2)->create()->all();

        $this->actingAs($user)
            ->post('/weather-alert-sources', $this->input(['all_screens' => false, 'screen_ids' => [$kitchen->sqid]]))
            ->assertSessionHasNoErrors();

        $interruption = Interruption::query()->sole();
        $this->assertFalse($interruption->all_screens);
        $this->assertSame([$kitchen->id], $interruption->screens()->pluck('screens.id')->all());
        $this->assertCount(1, app(InterruptionService::class)->activeForScreen($kitchen, now()));
        $this->assertCount(0, app(InterruptionService::class)->activeForScreen($office, now()));
    }

    public function test_all_alerts_include_watches_as_warnings_and_test_messages_are_never_shown(): void
    {
        $source = WeatherAlertSource::factory()->create(['alert_level' => WeatherAlertLevel::All]);

        $this->artisan('weather:alerts')->expectsOutputToContain('Checked 1 weather alert source.')->assertSuccessful();

        $this->assertSame(2, $source->interruptions()->count());
        $watch = $source->interruptions()->where('external_id', "{$source->sqid}:".self::WATCH)->sole();
        $this->assertSame(InterruptionLevel::Warning, $watch->level);
        $this->assertSame('2026-11-30 22:00:00', $watch->expires_at->utc()->format('Y-m-d H:i:s'), 'Without "ends", the message expiry is used.');
    }

    public function test_sources_in_the_same_place_share_one_request_and_keep_their_own_interruptions(): void
    {
        $user = User::factory()->create();
        WeatherAlertSource::factory()->for($user)->create(['name' => 'Home']);
        WeatherAlertSource::factory()->for($user)->create(['name' => 'Office']);

        $this->artisan('weather:alerts')->assertSuccessful();

        Http::assertSentCount(1);
        $this->assertSame(2, Interruption::query()->count());
    }

    public function test_a_refresh_updates_in_place_and_ends_alerts_that_are_gone(): void
    {
        $source = WeatherAlertSource::factory()->create(['alert_level' => WeatherAlertLevel::All]);
        $this->artisan('weather:alerts')->assertSuccessful();
        $tornado = $source->interruptions()->where('external_id', "{$source->sqid}:".self::TORNADO)->sole();

        $this->nwsAnswer = ['body' => $this->alertsWithout(self::WATCH), 'status' => 200];
        $this->travel(5)->minutes();
        $this->artisan('weather:alerts')->assertSuccessful();

        $this->assertSame($tornado->id, $source->interruptions()->where('external_id', "{$source->sqid}:".self::TORNADO)->sole()->id);
        $this->assertTrue($source->interruptions()->where('external_id', "{$source->sqid}:".self::WATCH)->sole()->expires_at->equalTo(now()), 'Gone from the feed: ended now.');
    }

    public function test_a_cleared_alert_is_not_brought_back(): void
    {
        $source = WeatherAlertSource::factory()->create();
        $this->artisan('weather:alerts')->assertSuccessful();

        app(InterruptionService::class)->clear($source->interruptions()->sole());
        $this->travel(5)->minutes();
        $this->artisan('weather:alerts')->assertSuccessful();

        $this->assertTrue($source->interruptions()->sole()->expires_at->isPast());
    }

    public function test_an_unavailable_service_keeps_what_is_showing_and_records_the_error(): void
    {
        $source = WeatherAlertSource::factory()->create();
        $this->artisan('weather:alerts')->assertSuccessful();

        $this->nwsAnswer = ['body' => 'Service unavailable', 'status' => 503];
        $this->artisan('weather:alerts')->expectsOutputToContain('Couldn\'t read alerts for 1.')->assertSuccessful();

        $this->assertTrue($source->interruptions()->sole()->expires_at->isFuture());
        $this->assertSame('The National Weather Service answered with HTTP 503.', $source->refresh()->last_error);
    }

    public function test_changing_the_screens_moves_its_alerts(): void
    {
        $user = User::factory()->create();
        $screen = Screen::factory()->for($user)->create();
        $source = WeatherAlertSource::factory()->for($user)->create();
        $this->artisan('weather:alerts')->assertSuccessful();

        $this->actingAs($user)
            ->put("/weather-alert-sources/{$source->sqid}", $this->input(['all_screens' => false, 'screen_ids' => [$screen->sqid]]))
            ->assertRedirect('/interruptions');

        $interruption = $source->interruptions()->sole();
        $this->assertFalse($interruption->all_screens);
        $this->assertSame([$screen->id], $interruption->screens()->pluck('screens.id')->all());
    }

    public function test_deleting_a_source_removes_its_interruptions(): void
    {
        $source = WeatherAlertSource::factory()->create();
        $this->artisan('weather:alerts')->assertSuccessful();

        $this->actingAs($source->user)
            ->delete("/weather-alert-sources/{$source->sqid}")
            ->assertSessionHas('success', 'Deleted "Cincinnati" and its alerts. You can restore it from Recently deleted.');

        $this->assertSoftDeleted($source);
        $this->assertSame(0, Interruption::query()->count(), 'Its alerts stop at once.');
    }

    public function test_check_now_fetches_straight_away(): void
    {
        $source = WeatherAlertSource::factory()->create();

        $this->actingAs($source->user)
            ->post("/weather-alert-sources/{$source->sqid}/refresh")
            ->assertSessionHas('success', 'Checked alerts for "Cincinnati".');

        $this->assertSame(1, $source->interruptions()->count());
    }

    public function test_someone_elses_source_is_off_limits(): void
    {
        $source = WeatherAlertSource::factory()->create();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get("/weather-alert-sources/{$source->sqid}/edit")->assertForbidden();
        $this->actingAs($stranger)->put("/weather-alert-sources/{$source->sqid}", $this->input())->assertForbidden();
        $this->actingAs($stranger)->post("/weather-alert-sources/{$source->sqid}/refresh")->assertForbidden();
        $this->actingAs($stranger)->delete("/weather-alert-sources/{$source->sqid}")->assertForbidden();

        $this->assertModelExists($source);
    }

    public function test_sources_are_listed_on_the_interruptions_page(): void
    {
        $source = WeatherAlertSource::factory()->create();

        $this->actingAs($source->user)->get('/interruptions')
            ->assertInertia(fn (Assert $page) => $page
                ->where('weatherSources.0.id', $source->sqid)
                ->where('weatherSources.0.alert_level', 'severe')
                ->where('weatherSources.0.all_screens', true));
    }

    public function test_the_command_runs_every_five_minutes(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('php artisan weather:alerts')->assertSuccessful();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        return [
            'name' => 'Cincinnati',
            'location_name' => 'Cincinnati, Ohio, United States',
            'latitude' => 39.1015,
            'longitude' => -84.5125,
            'alert_level' => 'severe',
            'all_screens' => true,
            'screen_ids' => [],
            ...$overrides,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function alertsWithout(string $id): array
    {
        $alerts = json_decode($this->fixture('weather/nws-alerts.json'), true);
        $alerts['features'] = array_values(array_filter($alerts['features'], fn (array $feature): bool => $feature['properties']['id'] !== $id));

        return $alerts;
    }
}
