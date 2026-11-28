<?php

declare(strict_types=1);

namespace Tests\Feature\Slides;

use App\Jobs\CheckSites;
use App\Models\Device;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Models\SiteCheck;
use App\Models\Slide;
use App\Models\User;
use App\Services\DeviceService;
use App\Services\PlaylistService;
use App\Services\ScreenService;
use App\Services\SiteMonitor;
use App\Services\SlideService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Spectator\Spectator;
use Tests\TestCase;

final class MonitorSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_monitor_slide_checks_its_sites_straight_after_saving(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/slides', [
                'name' => 'Our sites',
                'template' => 'monitor.site',
                'settings' => ['sites' => [
                    ['name' => ' Website ', 'url' => ' https://example.com '],
                    ['name' => 'Shop', 'url' => 'https://shop.example.com/health'],
                ]],
            ])
            ->assertRedirect('/slides');

        $slide = $user->slides()->sole();
        // Compared by value: MySQL's JSON column reorders keys.
        $this->assertEquals([['name' => 'Website', 'url' => 'https://example.com'], ['name' => 'Shop', 'url' => 'https://shop.example.com/health']], $slide->settings['sites']);
        $this->assertTrue($slide->settings['show_response_time']);
        Queue::assertPushed(CheckSites::class, fn (CheckSites $job): bool => $job->urls === ['https://example.com', 'https://shop.example.com/health']);
    }

    public function test_sites_must_be_named_web_addresses_up_to_eight(): void
    {
        Queue::fake();
        $site = fn (int $n): array => ['name' => "Site {$n}", 'url' => "https://{$n}.example.com"];

        $this->actingAs(User::factory()->create())
            ->post('/slides', ['name' => 'Bad', 'template' => 'monitor.site', 'settings' => ['sites' => [
                ['name' => '', 'url' => 'ftp://example.com'],
                ['name' => str_repeat('x', 21), 'url' => 'https://example.com'],
                ['name' => 'Again', 'url' => 'https://example.com'],
            ]]])
            ->assertSessionHasErrors(['settings.sites.0.name', 'settings.sites.0.url', 'settings.sites.1.name', 'settings.sites.2.url']);

        $this->actingAs(User::factory()->create())
            ->post('/slides', ['name' => 'Too many', 'template' => 'monitor.site', 'settings' => ['sites' => array_map($site, range(1, 9))]])
            ->assertSessionHasErrors('settings.sites');

        Queue::assertNothingPushed();
    }

    public function test_a_check_records_up_with_the_response_time_or_down_with_the_reason(): void
    {
        Http::fake([
            'up.example.com/*' => Http::response('OK'),
            'error.example.com/*' => Http::response('Oops', 503),
            'gone.example.com/*' => fn () => throw new ConnectionException('Timed out'),
        ]);
        $monitor = app(SiteMonitor::class);

        $up = $monitor->check('https://up.example.com/');
        $this->assertTrue($up->up);
        $this->assertSame(200, $up->http_status);
        $this->assertIsInt($up->response_ms);
        $this->assertNull($up->error);

        $error = $monitor->check('https://error.example.com/');
        $this->assertFalse($error->up);
        $this->assertSame('HTTP 503', $error->error);
        $this->assertNull($error->response_ms);

        $gone = $monitor->check('https://gone.example.com/');
        $this->assertFalse($gone->up);
        $this->assertSame('Couldn\'t connect to gone.example.com.', $gone->error);
    }

    public function test_a_private_address_is_down_and_never_requested(): void
    {
        Http::fake();
        $this->dns->hosts['intranet.example.com'] = ['192.168.1.10'];

        $check = app(SiteMonitor::class)->check('https://intranet.example.com/');

        $this->assertFalse($check->up);
        Http::assertNothingSent();
    }

    public function test_a_page_too_large_to_download_still_counts_as_up(): void
    {
        Http::fake(['big.example.com/*' => Http::response(str_repeat('x', 1_100_000))]);

        $this->assertTrue(app(SiteMonitor::class)->check('https://big.example.com/')->up);
    }

    public function test_the_command_checks_each_url_once_and_forgets_ones_no_longer_listed(): void
    {
        Http::fake(['*' => Http::response('OK')]);
        $user = User::factory()->create();
        $this->monitorSlide($user, ['https://a.example.com', 'https://b.example.com']);
        $this->monitorSlide($user, ['https://a.example.com']);
        $this->monitorSlide($user, ['https://deleted.example.com'])->delete();
        SiteCheck::query()->create(['url_hash' => SiteCheck::hashFor('https://old.example.com'), 'url' => 'https://old.example.com', 'up' => true, 'checked_at' => now()]);

        $this->artisan('sites:check')->expectsOutputToContain('Checked 2 sites, 0 down.')->assertSuccessful();

        Http::assertSentCount(2);
        $this->assertEqualsCanonicalizing(['https://a.example.com', 'https://b.example.com'], SiteCheck::query()->pluck('url')->all());
    }

    public function test_the_command_runs_every_five_minutes(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('php artisan sites:check')->assertSuccessful();
    }

    public function test_the_device_gets_each_sites_status_in_order(): void
    {
        Spectator::using('openapi.yaml');
        Http::fake(['up.example.com/*' => Http::response('OK'), 'down.example.com/*' => Http::response('', 500)]);
        [$item, $token] = $this->onAScreen(['https://up.example.com', 'https://down.example.com', 'https://new.example.com']);
        $monitor = app(SiteMonitor::class);
        $monitor->check('https://up.example.com');
        $monitor->check('https://down.example.com');

        $response = $this->withToken($token)->getJson("/api/v1/screen/views/{$item->sqid}")
            ->assertValidResponse(200)
            ->assertJsonPath('data.attributes.status', 'ok')
            ->assertJsonPath('data.attributes.content.sites.0.name', 'Site 1')
            ->assertJsonPath('data.attributes.content.sites.0.status', 'up')
            ->assertJsonPath('data.attributes.content.sites.1.status', 'down')
            ->assertJsonPath('data.attributes.content.sites.1.response_ms', null)
            ->assertJsonPath('data.attributes.content.sites.2.status', 'unknown');

        $this->assertIsInt($response->json('data.attributes.content.sites.0.response_ms'));
    }

    public function test_old_checks_make_the_slide_stale(): void
    {
        Spectator::using('openapi.yaml');
        Http::fake(['*' => Http::response('OK')]);
        [$item, $token] = $this->onAScreen(['https://up.example.com']);
        app(SiteMonitor::class)->check('https://up.example.com');

        $this->travel(20)->minutes();

        $this->withToken($token)->getJson("/api/v1/screen/views/{$item->sqid}")
            ->assertValidResponse(200)
            ->assertJsonPath('data.attributes.status', 'stale');
    }

    /**
     * @param  list<string>  $urls
     */
    private function monitorSlide(User $owner, array $urls): Slide
    {
        Queue::fake();

        return app(SlideService::class)->create($owner, 'Sites', 'monitor.site', [
            'sites' => array_map(fn (string $url, int $i): array => ['name' => 'Site '.($i + 1), 'url' => $url], $urls, array_keys($urls)),
        ]);
    }

    /**
     * A monitor slide in a screen's playlist, and a device token for that screen.
     *
     * @param  list<string>  $urls
     * @return array{PlaylistItem, string}
     */
    private function onAScreen(array $urls): array
    {
        $screen = Screen::factory()->create();
        $playlists = app(PlaylistService::class);
        $playlist = $playlists->create($screen->user, 'Ops');
        $item = $playlists->appendSlide($playlist, $this->monitorSlide($screen->user, $urls), 20);
        app(ScreenService::class)->assignPlaylist($screen, $playlist);

        return [$item, app(DeviceService::class)->issueToken(Device::factory()->for($screen)->create())];
    }
}
