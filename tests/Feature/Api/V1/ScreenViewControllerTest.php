<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Device;
use App\Models\NewsSource;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\ScheduleBlock;
use App\Models\Screen;
use App\Models\Slide;
use App\Services\DeviceService;
use App\Services\Feeds\NewsCollector;
use App\Services\Logos\NewsSourceLogos;
use App\Services\PlaylistService;
use App\Services\ScreenService;
use App\Services\SlideService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Spectator\Spectator;
use Tests\TestCase;

final class ScreenViewControllerTest extends TestCase
{
    use RefreshDatabase;

    private const array CINCINNATI = ['name' => 'CINCINNATI', 'latitude' => 39.1015, 'longitude' => -84.5125];

    private Screen $screen;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->screen = Screen::factory()->create(['timezone' => 'America/New_York', 'clock_24h' => false]);
        $device = Device::factory()->for($this->screen)->create();
        $this->token = app(DeviceService::class)->issueToken($device);
        $this->travelTo('2026-11-27 20:15:00');

        // Every request and response here must match the API contract (openapi/openapi.yaml).
        Spectator::using('openapi.yaml');
    }

    public function test_weather_today_content(): void
    {
        $this->fakeWeather();
        $item = $this->item('weather.today', ['location' => self::CINCINNATI], 30);

        $this->fetchView($item)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('data.type', 'views')
            ->assertJsonPath('data.id', $item->sqid)
            ->assertJsonPath('data.attributes.template', 'weather.today')
            ->assertJsonPath('data.attributes.status', 'ok')
            ->assertJsonPath('data.attributes.content.location.name', 'CINCINNATI')
            ->assertJsonPath('data.attributes.content.units', ['temp' => 'F', 'speed' => 'mph', 'precip' => 'in'])
            ->assertJsonPath('data.attributes.content.current.temp', 39)
            ->assertJsonPath('data.attributes.content.current.feels_like', 31)
            ->assertJsonPath('data.attributes.content.current.condition', 'drizzle')
            ->assertJsonPath('data.attributes.content.current.label', 'Drizzle')
            ->assertJsonPath('data.attributes.content.current.wind', ['speed' => 11, 'gust' => 27, 'dir' => 'W'])
            ->assertJsonPath('data.attributes.content.today.high', 43)
            ->assertJsonPath('data.attributes.content.today.low', 36)
            ->assertJsonPath('data.attributes.content.today.precip_chance', 95)
            ->assertJsonPath('data.attributes.content.today.precip_total', 0.2)
            ->assertJsonPath('data.attributes.content.today.sunrise', '7:34AM')
            ->assertJsonPath('data.attributes.content.today.sunset', '5:16PM');

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'timezone=America%2FNew_York')
            && str_contains($request->url(), 'temperature_unit=fahrenheit')
            && str_starts_with($request->header('User-Agent')[0], 'Marquee/'));
    }

    public function test_a_24_hour_screen_gets_24_hour_times(): void
    {
        $this->fakeWeather();
        $this->screen->update(['clock_24h' => true]);
        $item = $this->item('weather.today', ['location' => self::CINCINNATI], 30);

        $this->fetchView($item)->assertJsonPath('data.attributes.content.today.sunset', '17:16');
    }

    public function test_weather_forecast_content(): void
    {
        $this->fakeWeather();
        $item = $this->item('weather.forecast', ['location' => self::CINCINNATI, 'days' => 5, 'today_label' => 'NOW'], 20);

        $this->fetchView($item)
            ->assertOk()
            ->assertJsonCount(5, 'data.attributes.content.days')
            ->assertJsonPath('data.attributes.content.days.0.label', 'NOW')
            ->assertJsonPath('data.attributes.content.days.0.is_today', true)
            ->assertJsonPath('data.attributes.content.days.1.label', 'SAT')
            ->assertJsonPath('data.attributes.content.days.2.condition', 'rain')
            ->assertJsonPath('data.attributes.content.days.2.precip_chance', 100);
    }

    public function test_weather_place_names_and_labels_reach_the_device_as_printable_ascii(): void
    {
        $this->fakeWeather();
        $zurich = ['name' => 'Zürich', 'latitude' => 47.3769, 'longitude' => 8.5417];
        $today = $this->item('weather.today', ['location' => $zurich], 30);
        $week = $this->item('weather.forecast', ['location' => $zurich, 'today_label' => 'Hoy é'], 20);

        $this->fetchView($today)->assertOk()->assertJsonPath('data.attributes.content.location.name', 'Zurich');
        $this->fetchView($week)
            ->assertOk()
            ->assertJsonPath('data.attributes.content.location.name', 'Zurich')
            ->assertJsonPath('data.attributes.content.days.0.label', 'HOY E');
    }

    public function test_a_forecast_can_start_tomorrow(): void
    {
        $this->fakeWeather();
        $item = $this->item('weather.forecast', ['location' => self::CINCINNATI, 'days' => 7, 'include_today' => false], 20);

        $this->fetchView($item)
            ->assertJsonCount(7, 'data.attributes.content.days')
            ->assertJsonPath('data.attributes.content.days.0.date', '2026-11-28')
            ->assertJsonPath('data.attributes.content.days.0.is_today', false);
    }

    public function test_after_midnight_weather_fetched_the_day_before_starts_from_the_new_today(): void
    {
        $this->travelTo('2026-11-27 23:55:00 America/New_York');
        $this->fakeWeather();
        $today = $this->item('weather.today', ['location' => self::CINCINNATI], 30);
        $week = $this->item('weather.forecast', ['location' => self::CINCINNATI, 'days' => 5], 20);
        $this->fetchView($today)->assertOk()->assertJsonPath('data.attributes.content.today.date', '2026-11-27');

        // 00:03 in Cincinnati: the cached response (fetched at 23:55) still starts with the 27th.
        $this->travelTo('2026-11-28 00:03:00 America/New_York');

        $this->fetchView($today)
            ->assertOk()
            ->assertJsonPath('data.attributes.content.today.date', '2026-11-28')
            ->assertJsonPath('data.attributes.content.today.high', 49);
        $this->fetchView($week)
            ->assertOk()
            ->assertJsonCount(5, 'data.attributes.content.days')
            ->assertJsonPath('data.attributes.content.days.0.date', '2026-11-28')
            ->assertJsonPath('data.attributes.content.days.0.is_today', true)
            ->assertJsonPath('data.attributes.content.days.0.label', 'TODAY');
        Http::assertSentCount(1);
    }

    public function test_weather_data_that_does_not_include_today_is_a_503(): void
    {
        $this->fakeWeather();   // the fixture covers 2026-11-27 to 2026-12-04
        $this->travelTo('2026-12-10 12:00:00');
        $today = $this->item('weather.today', ['location' => self::CINCINNATI], 30);
        $week = $this->item('weather.forecast', ['location' => self::CINCINNATI], 20);

        $this->fetchView($today)->assertStatus(503);
        $this->fetchView($week)->assertStatus(503);
    }

    public function test_weather_is_cached_and_shared_between_templates(): void
    {
        $this->fakeWeather();
        $today = $this->item('weather.today', ['location' => self::CINCINNATI], 30);
        $week = $this->item('weather.forecast', ['location' => self::CINCINNATI], 20);

        $this->fetchView($today)->assertOk();
        $this->fetchView($week)->assertOk();
        $this->fetchView($today)->assertOk();

        Http::assertSentCount(1);
    }

    public function test_stale_weather_is_served_when_the_source_is_down(): void
    {
        Cache::flush();
        Http::fake(['api.open-meteo.com/*' => Http::sequence()
            ->push($this->fixture('weather/open-meteo.json'))
            ->push('Service unavailable', 503)]);
        $item = $this->item('weather.today', ['location' => self::CINCINNATI], 30);
        $this->fetchView($item)->assertJsonPath('data.attributes.status', 'ok');

        // The cached copy expires, and Open-Meteo is down.
        $this->travel(11)->minutes();

        $this->fetchView($item)
            ->assertOk()
            ->assertJsonPath('data.attributes.status', 'stale')
            ->assertJsonPath('data.attributes.content.current.temp', 39);
    }

    public function test_no_weather_at_all_is_a_503(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response('Service unavailable', 503)]);
        $item = $this->item('weather.today', ['location' => self::CINCINNATI], 30);

        $this->fetchView($item)->assertStatus(503)->assertJsonPath('errors.0.status', '503');
    }

    public function test_news_headlines_fill_the_items_duration_exactly(): void
    {
        $source = $this->newsSource('https://news.example.com/feed', 'rss.xml');
        $item = $this->item('news.headlines', [
            'news_source_ids' => [$source->id],
            'max_age_h' => 720,
            'timing' => ['mode' => 'fixed', 'seconds' => 10],
        ], 45);

        $response = $this->fetchView($item)->assertOk();
        $headlines = $response->json('data.attributes.content.headlines');

        $this->assertCount(2, $headlines, 'The fixture feed has two usable items.');
        $this->assertSame(45, array_sum(array_column($headlines, 'display_s')));
        $this->assertSame('City council approves new park', $headlines[0]['title']);
        $this->assertSame('Storms expected "through the weekend"', $headlines[1]['title'], 'Curly quotes become plain ASCII.');
        $this->assertSame(['index' => 1, 'total' => 2], $headlines[0]['position']);
        $this->assertSame($source->sqid, $headlines[0]['source']);
        $response->assertJsonPath("data.attributes.content.sources.{$source->sqid}.accent", $source->accent_color);
    }

    public function test_news_sources_include_their_logo_reference(): void
    {
        Storage::fake('local');
        $source = $this->newsSource('https://news.example.com/feed', 'rss.xml');
        app(NewsSourceLogos::class)->upload($source, UploadedFile::fake()->createWithContent('logo.png', $this->pngImage()));
        $hash = $source->refresh()->logo_hash;
        $item = $this->item('news.headlines', ['news_source_ids' => [$source->id], 'max_age_h' => 720], 30);

        $this->fetchView($item)->assertJsonPath("data.attributes.content.sources.{$source->sqid}.logo", [
            'id' => $hash,
            'url' => "/api/v1/assets/{$hash}",
            'format' => 'rgb565le',
            'width' => 40,
            'height' => 40,
            'hash' => $hash,
        ]);
    }

    public function test_reading_time_is_based_on_word_count(): void
    {
        $source = $this->newsSource('https://news.example.com/feed', 'rss.xml');
        $item = $this->item('news.headlines', [
            'news_source_ids' => [$source->id],
            'max_age_h' => 720,
            'timing' => ['mode' => 'reading', 'words_per_minute' => 60, 'base_s' => 0, 'min_s' => 1, 'max_s' => 60],
        ], 10);

        $headlines = $this->fetchView($item)->json('data.attributes.content.headlines');

        // Both fixture headlines are 5 words: at 60 words a minute, 5 s each, filling 10 s.
        $this->assertSame([5, 5], array_column($headlines, 'display_s'));
    }

    public function test_continue_rotation_moves_on_each_showing_the_same_for_every_device(): void
    {
        $source = $this->newsSource('https://news.example.com/feed', 'rss.xml');
        $item = $this->item('news.headlines', [
            'news_source_ids' => [$source->id],
            'max_age_h' => 720,
            'rotation' => 'continue',
            'timing' => ['mode' => 'fixed', 'seconds' => 10],
        ], 10);

        $first = $this->fetchView($item)->json('data.attributes.content.headlines.0.title');
        $again = $this->fetchView($item)->json('data.attributes.content.headlines.0.title');
        $this->travel(10)->seconds();
        $next = $this->fetchView($item)->json('data.attributes.content.headlines.0.title');

        $this->assertSame($first, $again, 'Within one showing, every request gets the same headlines.');
        $this->assertNotSame($first, $next, 'The next showing continues with the next headline.');
    }

    public function test_old_headlines_are_left_out_and_nothing_left_is_a_503(): void
    {
        $source = $this->newsSource('https://news.example.com/feed', 'rss.xml');
        $item = $this->item('news.headlines', ['news_source_ids' => [$source->id], 'max_age_h' => 1], 60);
        $this->travelTo('2026-12-15 12:00:00');

        $this->fetchView($item)->assertStatus(503);
    }

    public function test_news_never_fetches_feeds_during_a_device_request(): void
    {
        $source = $this->newsSource('https://news.example.com/feed', 'rss.xml');
        $item = $this->item('news.headlines', ['news_source_ids' => [$source->id], 'max_age_h' => 720], 30);
        Http::fake(fn () => throw new \RuntimeException('No HTTP during a device request.'));

        $this->fetchView($item)->assertOk()->assertJsonPath('data.attributes.status', 'ok');
    }

    public function test_news_is_stale_while_a_feed_is_failing(): void
    {
        $source = $this->newsSource('https://news.example.com/feed', 'rss.xml');
        $item = $this->item('news.headlines', ['news_source_ids' => [$source->id], 'max_age_h' => 720], 30);
        $source->forceFill(['failure_count' => 2, 'last_error' => 'HTTP 500'])->save();

        $this->fetchView($item)->assertOk()->assertJsonPath('data.attributes.status', 'stale');
    }

    public function test_a_source_never_collected_has_nothing_to_show(): void
    {
        $source = NewsSource::factory()->for($this->screen->user)->create();
        $item = $this->item('news.headlines', ['news_source_ids' => [$source->id]], 30);

        $this->fetchView($item)->assertStatus(503);
    }

    public function test_items_outside_the_screens_current_playlist_are_not_found(): void
    {
        $this->fakeWeather();
        $other = PlaylistItem::factory()->create();

        $this->fetchView($other)->assertNotFound()->assertJsonPath('errors.0.status', '404');
        $this->withToken($this->token)->getJson('/api/v1/screen/views/itm_zzzzzz')->assertValidResponse(404);
    }

    public function test_while_a_schedule_block_applies_its_playlists_items_are_served_instead(): void
    {
        $this->fakeWeather();
        $usual = $this->item('weather.today', ['location' => self::CINCINNATI], 30);
        $night = Playlist::factory()->for($this->screen->user)->create();
        $nightSlide = app(SlideService::class)->create($this->screen->user, 'Night', 'weather.forecast', ['location' => self::CINCINNATI]);
        $nightItem = app(PlaylistService::class)->appendSlide($night, $nightSlide, 30);
        ScheduleBlock::factory()->for($this->screen)->create(['starts_at' => '22:00', 'ends_at' => '06:30', 'playlist_id' => $night->id]);

        // 23:00 in New York.
        $this->travelTo('2026-12-01 04:00:00');
        $this->fetchView($nightItem)->assertOk()->assertJsonPath('data.attributes.template', 'weather.forecast');
        $this->fetchView($usual)->assertNotFound();

        // 12:00 in New York.
        $this->travelTo('2026-12-01 17:00:00');
        $this->fetchView($usual)->assertOk();
        $this->fetchView($nightItem)->assertNotFound();
    }

    private function fetchView(PlaylistItem $item): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->token)
            ->getJson("/api/v1/screen/views/{$item->sqid}")
            ->assertValidRequest()
            ->assertValidResponse();
    }

    /**
     * Put a new slide at the end of the screen's playlist.
     *
     * @param  array<string, mixed>  $settings
     */
    private function item(string $template, array $settings, int $duration): PlaylistItem
    {
        $owner = $this->screen->user;
        $playlist = $this->screen->playlist ?? tap(app(PlaylistService::class)->create($owner, 'Test'), function ($playlist): void {
            app(ScreenService::class)->assignPlaylist($this->screen, $playlist);
            $this->screen->refresh();
        });
        $slide = app(SlideService::class)->create($owner, $template, $template, $settings);

        return app(PlaylistService::class)->appendSlide($playlist, $slide, $duration);
    }

    /**
     * A news source with its feed already collected (as news:collect would).
     */
    private function newsSource(string $url, string $fixture): NewsSource
    {
        Http::fake([$url => Http::response($this->fixture("feeds/{$fixture}"), 200, ['Content-Type' => 'application/rss+xml'])]);

        $source = NewsSource::factory()->for($this->screen->user)->create(['feed_url' => $url]);
        app(NewsCollector::class)->collect($source);

        return $source->refresh();
    }

    private function fakeWeather(): void
    {
        Cache::flush();
        Http::fake(['api.open-meteo.com/*' => Http::response($this->fixture('weather/open-meteo.json'))]);
    }
}
