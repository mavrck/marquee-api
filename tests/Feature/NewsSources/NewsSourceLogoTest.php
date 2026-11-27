<?php

declare(strict_types=1);

namespace Tests\Feature\NewsSources;

use App\Enums\LogoSource;
use App\Models\Device;
use App\Models\NewsSource;
use App\Models\Screen;
use App\Models\User;
use App\Services\DeviceService;
use App\Services\Logos\NewsSourceLogos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spectator\Spectator;
use Tests\TestCase;

final class NewsSourceLogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_a_new_source_takes_the_feeds_image_as_its_logo(): void
    {
        Http::fake([
            'https://news.example.com/feed' => Http::response($this->fixture('feeds/rss.xml')),
            'https://news.example.com/logo.png' => Http::response($this->pngImage(), 200, ['Content-Type' => 'image/png']),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/news-sources', ['feed_url' => 'https://news.example.com/feed', 'accent_color' => '#FF5A23'])->assertSessionHasNoErrors();

        $source = $user->newsSources()->sole();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', (string) $source->logo_hash);
        Storage::disk('local')->assertExists("logos/{$source->logo_hash}.rgb565");
    }

    public function test_without_a_feed_image_the_websites_icon_is_used(): void
    {
        Http::fake([
            'https://news.example.com/feed' => Http::response($this->fixture('feeds/rss.xml')),
            'https://news.example.com/logo.png' => Http::response('Not found', 404),
            'https://news.example.com/' => Http::response('<html><head><link rel="icon" href="/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/touch.png"></head></html>', 200, ['Content-Type' => 'text/html']),
            'https://news.example.com/touch.png' => Http::response($this->pngImage(), 200, ['Content-Type' => 'image/png']),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/news-sources', ['feed_url' => 'https://news.example.com/feed', 'accent_color' => '#FF5A23'])->assertSessionHasNoErrors();

        $source = $user->newsSources()->sole();
        $this->assertSame(LogoSource::Site, $source->logo_source);
        $this->assertNotNull($source->logo_hash);
        Http::assertNotSent(fn ($request): bool => str_ends_with($request->url(), '.svg'));
    }

    public function test_no_logo_anywhere_does_not_stop_the_source_being_added(): void
    {
        Http::fake([
            'https://news.example.com/feed' => Http::response($this->fixture('feeds/rss.xml')),
            'https://news.example.com/*' => Http::response('Not found', 404),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/news-sources', ['feed_url' => 'https://news.example.com/feed', 'accent_color' => '#FF5A23'])->assertSessionHasNoErrors();

        $this->assertNull($user->newsSources()->sole()->logo_hash);
    }

    public function test_a_logo_can_be_uploaded_previewed_and_removed(): void
    {
        $source = NewsSource::factory()->create();

        $this->actingAs($source->user)
            ->post("/news-sources/{$source->sqid}/logo", ['logo' => UploadedFile::fake()->createWithContent('logo.png', $this->pngImage())])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Logo saved. It won\'t be replaced automatically.');

        $hash = $source->refresh()->logo_hash;
        $this->assertNotNull($hash);
        $this->assertSame(LogoSource::Upload, $source->logo_source);

        $this->actingAs($source->user)->get("/news-sources/{$source->sqid}/logo")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->actingAs($source->user)->delete("/news-sources/{$source->sqid}/logo")->assertSessionHas('success', 'Logo removed.');

        $this->assertNull($source->refresh()->logo_hash);
        Storage::disk('local')->assertMissing("logos/{$hash}.rgb565");
    }

    public function test_only_raster_images_are_accepted(): void
    {
        $source = NewsSource::factory()->create();

        $this->actingAs($source->user)
            ->post("/news-sources/{$source->sqid}/logo", ['logo' => UploadedFile::fake()->create('logo.svg', 2, 'image/svg+xml')])
            ->assertSessionHasErrors('logo');
    }

    public function test_a_logo_can_come_from_an_image_url(): void
    {
        Http::fake(['https://cdn.example.com/brand.png' => Http::response($this->pngImage(), 200, ['Content-Type' => 'image/png'])]);
        $source = NewsSource::factory()->create();

        $this->actingAs($source->user)->post("/news-sources/{$source->sqid}/logo/from-url", ['logo_url' => 'https://cdn.example.com/brand.png'])->assertSessionHasNoErrors();
        $this->assertSame(LogoSource::Url, $source->refresh()->logo_source);

        $this->actingAs($source->user)->post("/news-sources/{$source->sqid}/logo/from-url", ['logo_url' => 'http://127.0.0.1/logo.png'])->assertSessionHasErrors('logo_url');
    }

    public function test_automatic_lookups_never_replace_the_users_logo_unless_asked(): void
    {
        Http::fake([
            'https://news.example.com/feed' => Http::response($this->fixture('feeds/rss.xml')),
            'https://news.example.com/logo.png' => Http::response($this->pngImage(40, 40), 200, ['Content-Type' => 'image/png']),
        ]);
        $source = NewsSource::factory()->create(['feed_url' => 'https://news.example.com/feed']);
        $logos = app(NewsSourceLogos::class);
        $logos->upload($source, UploadedFile::fake()->createWithContent('logo.png', $this->pngImage()));
        $chosen = $source->refresh()->logo_hash;

        $this->assertNull($logos->findAutomatically($source, 'https://news.example.com/logo.png'));
        $this->assertSame($chosen, $source->refresh()->logo_hash);

        // "Find automatically" in the web UI is the user asking.
        $this->actingAs($source->user)->post("/news-sources/{$source->sqid}/logo/automatic")->assertSessionHas('success', 'Using the feed\'s image as the logo.');
        $this->assertSame(LogoSource::Feed, $source->refresh()->logo_source);
        $this->assertNotSame($chosen, $source->logo_hash);
    }

    public function test_other_users_logos_cannot_be_seen_or_changed(): void
    {
        $source = NewsSource::factory()->create();
        app(NewsSourceLogos::class)->upload($source, UploadedFile::fake()->createWithContent('logo.png', $this->pngImage()));
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get("/news-sources/{$source->sqid}/logo")->assertForbidden();
        $this->actingAs($intruder)->delete("/news-sources/{$source->sqid}/logo")->assertForbidden();
        $this->assertNotNull($source->refresh()->logo_hash);
    }

    public function test_devices_fetch_their_accounts_logo_bitmaps(): void
    {
        Spectator::using('openapi.yaml');
        $source = NewsSource::factory()->create();
        app(NewsSourceLogos::class)->upload($source, UploadedFile::fake()->createWithContent('logo.png', $this->pngImage()));
        $hash = $source->refresh()->logo_hash;
        $device = Device::factory()->for(Screen::factory()->for($source->user))->create();
        $token = app(DeviceService::class)->issueToken($device);

        $response = $this->withToken($token)->get("/api/v1/assets/{$hash}")
            ->assertValidResponse(200)
            ->assertHeader('Content-Type', 'application/octet-stream')
            ->assertHeader('X-Asset-Format', 'rgb565le')
            ->assertHeader('X-Asset-Width', '40');

        $this->assertSame(3200, strlen((string) $response->getContent()));
        $this->assertStringContainsString('immutable', (string) $response->headers->get('Cache-Control'));
    }

    public function test_converting_rebuilds_a_missing_bitmap_instead_of_failing(): void
    {
        $source = NewsSource::factory()->create();
        $logos = app(NewsSourceLogos::class);
        $logos->upload($source, UploadedFile::fake()->createWithContent('logo.png', $this->pngImage()));
        Storage::disk('local')->delete($logos->bitmapPath($source->refresh()->logo_hash));

        $this->artisan('logo:convert')->expectsOutputToContain('Converted 1 logo to 40 × 40.')->assertSuccessful();

        $this->assertTrue(Storage::disk('local')->exists($logos->bitmapPath($source->refresh()->logo_hash)));
    }

    public function test_changing_the_size_and_converting_gives_new_bitmaps_and_ids(): void
    {
        Spectator::using('openapi.yaml');
        $source = NewsSource::factory()->create();
        app(NewsSourceLogos::class)->upload($source, UploadedFile::fake()->createWithContent('logo.png', $this->pngImage()));
        $oldHash = $source->refresh()->logo_hash;

        config(['marquee.logos.width' => 32, 'marquee.logos.height' => 32]);
        $this->artisan('logo:convert')->expectsOutputToContain('Converted 1 logo to 32 × 32.')->assertSuccessful();
        $this->artisan('logo:convert')->expectsOutputToContain('Converted 0 logos')->assertSuccessful();

        $source->refresh();
        $this->assertNotSame($oldHash, $source->logo_hash, 'Devices see a new asset ID.');
        $this->assertSame(LogoSource::Upload, $source->logo_source, 'Still the user\'s own logo.');
        Storage::disk('local')->assertMissing("logos/{$oldHash}.rgb565");

        $device = Device::factory()->for(Screen::factory()->for($source->user))->create();
        $response = $this->withToken(app(DeviceService::class)->issueToken($device))->get("/api/v1/assets/{$source->logo_hash}")
            ->assertValidResponse(200)
            ->assertHeader('X-Asset-Width', '32');
        $this->assertSame(32 * 32 * 2, strlen((string) $response->getContent()));
    }

    public function test_the_black_level_reconverts_the_logo(): void
    {
        $source = NewsSource::factory()->create();
        app(NewsSourceLogos::class)->upload($source, UploadedFile::fake()->createWithContent('logo.png', $this->pngImage()));
        $before = $source->refresh()->logo_hash;

        $this->actingAs($source->user)->put("/news-sources/{$source->sqid}/logo/black-level", ['black_level' => 300])->assertSessionHasErrors('black_level');
        $this->actingAs($source->user)->put("/news-sources/{$source->sqid}/logo/black-level", ['black_level' => 64])->assertSessionHasNoErrors();

        $source->refresh();
        $this->assertSame(64, $source->logo_black_level);
        $this->assertSame(LogoSource::Upload, $source->logo_source);
        $this->assertNotNull($source->logo_hash);
        $this->assertSame($before, $source->logo_hash, 'This test image has no near-black pixels, so nothing changes.');

        $this->actingAs(User::factory()->create())->put("/news-sources/{$source->sqid}/logo/black-level", ['black_level' => 0])->assertForbidden();
    }

    public function test_logos_found_automatically_are_checked_again_but_chosen_ones_are_not(): void
    {
        Http::fake([
            'https://news.example.com/feed' => Http::response($this->fixture('feeds/rss.xml')),
            'https://news.example.com/logo.png' => Http::response($this->pngImage(60, 60), 200, ['Content-Type' => 'image/png']),
        ]);
        $found = NewsSource::factory()->create(['feed_url' => 'https://news.example.com/feed', 'logo_source' => 'site']);
        $none = NewsSource::factory()->create(['feed_url' => 'https://news.example.com/feed']);
        $chosen = NewsSource::factory()->create(['feed_url' => 'https://news.example.com/feed']);
        app(NewsSourceLogos::class)->upload($chosen, UploadedFile::fake()->createWithContent('logo.png', $this->pngImage()));
        $chosenHash = $chosen->refresh()->logo_hash;

        $this->artisan('logo:find')->expectsOutputToContain('Queued 2 news sources.')->assertSuccessful();

        $this->assertSame(LogoSource::Feed, $found->refresh()->logo_source);
        $this->assertNotNull($found->logo_checked_at);
        $this->assertSame(LogoSource::Feed, $none->refresh()->logo_source);
        $this->assertSame($chosenHash, $chosen->refresh()->logo_hash);
        $this->assertNull($chosen->logo_checked_at);

        $hash = $found->logo_hash;
        $this->artisan('logo:find', ['--source' => $found->sqid, '--sync' => true])->expectsOutputToContain('Checked 1 news source.')->assertSuccessful();
        $this->assertSame($hash, $found->refresh()->logo_hash, 'The same icon keeps the same asset ID.');
        Storage::disk('local')->assertExists("logos/{$hash}.rgb565");
    }

    public function test_logo_find_runs_weekly(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('php artisan logo:find')->assertSuccessful();
    }

    public function test_finding_logos_for_an_unknown_source_fails(): void
    {
        $this->artisan('logo:find', ['--source' => 'nws_zzzzzz'])
            ->expectsOutputToContain('No news source with the ID "nws_zzzzzz".')
            ->assertFailed();
    }

    public function test_devices_cannot_fetch_another_accounts_logos(): void
    {
        Spectator::using('openapi.yaml');
        $source = NewsSource::factory()->create();
        app(NewsSourceLogos::class)->upload($source, UploadedFile::fake()->createWithContent('logo.png', $this->pngImage()));
        $token = app(DeviceService::class)->issueToken(Device::factory()->create());

        $this->withToken($token)->getJson("/api/v1/assets/{$source->refresh()->logo_hash}")->assertValidResponse(404);
        $this->withToken($token)->getJson('/api/v1/assets/not-a-hash')->assertNotFound();
    }
}
