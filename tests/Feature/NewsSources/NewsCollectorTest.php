<?php

declare(strict_types=1);

namespace Tests\Feature\NewsSources;

use App\Jobs\CollectNewsSource;
use App\Models\NewsItem;
use App\Models\NewsSource;
use App\Services\Feeds\NewsCollector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class NewsCollectorTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = 'https://news.example.com/feed';

    private NewsCollector $collector;

    protected function setUp(): void
    {
        parent::setUp();
        $this->collector = app(NewsCollector::class);
        $this->travelTo('2026-11-27 20:00:00');
    }

    public function test_it_stores_cleaned_headlines_and_the_feeds_validators(): void
    {
        $this->fakeFeed(headers: ['ETag' => '"v1"', 'Last-Modified' => 'Fri, 27 Nov 2026 19:00:00 GMT']);
        $source = NewsSource::factory()->create(['feed_url' => self::URL]);

        $this->assertSame(2, $this->collector->collect($source)->added);

        $source->refresh();
        $this->assertSame(['City council approves new park', 'Storms expected "through the weekend"'], $source->items()->pluck('title')->all());
        $this->assertSame('"v1"', $source->etag);
        $this->assertSame('Fri, 27 Nov 2026 19:00:00 GMT', $source->last_modified);
        $this->assertNotNull($source->last_succeeded_at);
        $this->assertSame(0, $source->failure_count);
    }

    public function test_the_next_fetch_is_conditional_and_a_304_keeps_everything(): void
    {
        $source = NewsSource::factory()->create(['feed_url' => self::URL, 'etag' => '"v1"', 'last_modified' => 'Fri, 27 Nov 2026 19:00:00 GMT']);
        NewsItem::factory()->for($source)->create(['title' => 'Kept']);
        Http::fake([self::URL => Http::response('', 304)]);

        $this->assertSame(0, $this->collector->collect($source)->added);

        Http::assertSent(fn (Request $request): bool => $request->header('If-None-Match') === ['"v1"']
            && $request->header('If-Modified-Since') === ['Fri, 27 Nov 2026 19:00:00 GMT']);
        $this->assertSame(['Kept'], $source->items()->pluck('title')->all());
        $this->assertNull($source->refresh()->last_error);
    }

    public function test_known_stories_keep_when_they_were_first_seen(): void
    {
        $this->fakeFeed();
        $source = NewsSource::factory()->create(['feed_url' => self::URL]);
        $this->collector->collect($source);
        $firstSeen = $source->items()->first()->first_seen_at;

        $this->travel(2)->hours();
        $this->assertSame(0, $this->collector->collect($source)->added, 'Nothing new the second time.');

        $this->assertEquals($firstSeen, $source->items()->first()->first_seen_at);
        $this->assertSame(2, $source->items()->count());
    }

    public function test_only_the_newest_items_are_kept(): void
    {
        $this->fakeFeed();
        $source = NewsSource::factory()->create(['feed_url' => self::URL]);
        NewsItem::factory()->for($source)->count(NewsCollector::KEEP_PER_SOURCE + 5)->create(['published_at' => now()->subDays(3)]);

        $this->collector->collect($source);

        $this->assertSame(NewsCollector::KEEP_PER_SOURCE, $source->items()->count());
        $this->assertTrue($source->items()->where('title', 'City council approves new park')->exists(), 'The newest stories are the ones kept.');
    }

    public function test_new_stories_are_counted_when_the_source_is_already_full(): void
    {
        $this->fakeFeed();
        $source = NewsSource::factory()->create(['feed_url' => self::URL]);
        NewsItem::factory()->for($source)->count(NewsCollector::KEEP_PER_SOURCE)->create(['published_at' => now()->subDays(3)]);

        $this->assertSame(2, $this->collector->collect($source)->added, 'Both stories in the feed are new.');
        $this->assertSame(NewsCollector::KEEP_PER_SOURCE, $source->items()->count());
    }

    public function test_failures_are_recorded_and_retried_less_often(): void
    {
        Http::fake([self::URL => Http::response('Down', 500)]);
        $source = NewsSource::factory()->create(['feed_url' => self::URL]);

        $result = $this->collector->collect($source);
        $source->refresh();

        $this->assertFalse($result->succeeded());
        $this->assertSame('The feed answered with HTTP 500.', $result->error);
        $this->assertSame(1, $source->failure_count);
        $this->assertSame('The feed answered with HTTP 500.', $source->last_error);
        $this->assertNull($source->last_succeeded_at);
        $this->assertFalse($this->collector->isDue($source));

        $this->travel(5)->minutes();
        $this->assertTrue($this->collector->isDue($source), 'First retry after 5 minutes.');

        $this->collector->collect($source);
        $this->collector->collect($source->refresh());
        $source->refresh();
        $this->travel(15)->minutes();
        $this->assertFalse($this->collector->isDue($source), 'Third failure waits 20 minutes.');
        $this->travel(5)->minutes();
        $this->assertTrue($this->collector->isDue($source));
    }

    public function test_a_healthy_source_is_due_every_refresh_interval(): void
    {
        $this->fakeFeed();
        $source = NewsSource::factory()->create(['feed_url' => self::URL]);
        $this->assertTrue($this->collector->isDue($source), 'Never fetched: due now.');

        $this->collector->collect($source);
        $source->refresh();

        $this->travel(8)->minutes();
        $this->assertFalse($this->collector->isDue($source));
        $this->travel(1)->minutes();
        $this->assertTrue($this->collector->isDue($source), 'Due on the next ten-minute run, even if it starts a little early.');
    }

    public function test_the_command_queues_a_job_per_source(): void
    {
        Queue::fake();
        $sources = NewsSource::factory()->count(2)->create();
        $backingOff = NewsSource::factory()->create(['failure_count' => 3, 'last_fetched_at' => now()]);

        $this->artisan('news:collect')->expectsOutputToContain('Queued 2 news sources.')->assertSuccessful();

        Queue::assertPushed(CollectNewsSource::class, 2);
        Queue::assertNotPushed(CollectNewsSource::class, fn (CollectNewsSource $job): bool => $job->source->is($backingOff));
    }

    public function test_the_job_collects_its_source(): void
    {
        $this->fakeFeed();
        $source = NewsSource::factory()->create(['feed_url' => self::URL]);

        CollectNewsSource::dispatch($source);

        $this->assertSame(2, $source->items()->count());
    }

    public function test_the_command_can_fetch_one_source_now(): void
    {
        $this->fakeFeed();
        $source = NewsSource::factory()->create(['feed_url' => self::URL, 'name' => 'Example News']);

        $this->artisan('news:collect', ['--source' => $source->sqid, '--sync' => true])->expectsOutputToContain('Example News')->assertSuccessful();
        $this->artisan('news:collect', ['--source' => 'nws_nope00'])->assertFailed();
    }

    public function test_the_command_runs_every_ten_minutes(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('*/10 * * * *  php artisan news:collect')->assertSuccessful();
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function fakeFeed(array $headers = []): void
    {
        Http::fake([self::URL => Http::response($this->fixture('feeds/rss.xml'), 200, ['Content-Type' => 'application/rss+xml', ...$headers])]);
    }
}
