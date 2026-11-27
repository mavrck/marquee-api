<?php

declare(strict_types=1);

namespace Tests\Feature\NewsSources;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class FeedLookupControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_look_up_feeds(): void
    {
        $this->postJson('/news-sources/lookup', ['url' => 'https://news.example.com/feed'])->assertUnauthorized();
    }

    public function test_a_feed_url_returns_a_preview(): void
    {
        Http::fake(['https://news.example.com/feed' => Http::response($this->fixture('feeds/rss.xml'), 200, ['Content-Type' => 'application/rss+xml'])]);

        $this->actingAs(User::factory()->create())
            ->postJson('/news-sources/lookup', ['url' => 'https://news.example.com/feed'])
            ->assertOk()
            ->assertJsonPath('feed_url', 'https://news.example.com/feed')
            ->assertJsonPath('discovered', false)
            ->assertJsonPath('format', 'RSS')
            ->assertJsonPath('title', 'Example News')
            ->assertJsonPath('items.0.title', 'City council approves new park')
            ->assertJsonPath('items.0.published_at', '2026-11-27T15:04:05+00:00');
    }

    public function test_a_homepage_that_links_to_a_feed_finds_it(): void
    {
        Http::fake([
            'https://news.example.com' => Http::response($this->fixture('feeds/homepage.html'), 200, ['Content-Type' => 'text/html']),
            'https://news.example.com/' => Http::response($this->fixture('feeds/homepage.html'), 200, ['Content-Type' => 'text/html']),
            'https://news.example.com/feeds/top.xml' => Http::response($this->fixture('feeds/rss.xml'), 200, ['Content-Type' => 'application/rss+xml']),
        ]);

        $this->actingAs(User::factory()->create())
            ->postJson('/news-sources/lookup', ['url' => 'https://news.example.com'])
            ->assertOk()
            ->assertJsonPath('feed_url', 'https://news.example.com/feeds/top.xml')
            ->assertJsonPath('discovered', true);
    }

    public function test_a_page_without_a_feed_is_refused(): void
    {
        Http::fake(['*' => Http::response($this->fixture('feeds/plain.html'), 200, ['Content-Type' => 'text/html'])]);

        $this->actingAs(User::factory()->create())
            ->postJson('/news-sources/lookup', ['url' => 'https://plain.example.com/'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['url' => 'doesn\'t link to an RSS or Atom feed']);
    }

    public function test_an_error_status_is_reported(): void
    {
        Http::fake(['*' => Http::response('Not found', 404)]);

        $this->actingAs(User::factory()->create())
            ->postJson('/news-sources/lookup', ['url' => 'https://news.example.com/gone'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['url' => 'HTTP 404']);
    }

    public function test_private_addresses_are_refused(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->postJson('/news-sources/lookup', ['url' => 'http://192.168.1.1/feed'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['url' => 'private or local network']);

        Http::assertNothingSent();
    }

    public function test_lookups_are_rate_limited(): void
    {
        Http::fake(['*' => Http::response($this->fixture('feeds/rss.xml'))]);
        $user = User::factory()->create();

        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($user)->postJson('/news-sources/lookup', ['url' => 'https://news.example.com/feed'])->assertOk();
        }

        $this->actingAs($user)->postJson('/news-sources/lookup', ['url' => 'https://news.example.com/feed'])->assertTooManyRequests();
    }
}
