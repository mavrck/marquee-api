<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Feeds;

use App\Services\Feeds\FeedReader;
use Tests\TestCase;

final class FeedReaderTest extends TestCase
{
    public function test_it_reads_rss_2(): void
    {
        $feed = (new FeedReader)->parse($this->fixture('feeds/rss.xml'));

        $this->assertNotNull($feed);
        $this->assertSame('RSS', $feed->format);
        $this->assertSame('Example News', $feed->title);
        $this->assertSame('https://news.example.com/', $feed->siteUrl);
        $this->assertSame('Latest & greatest stories', $feed->description);
        $this->assertCount(2, $feed->items, 'Items without a title are skipped.');
        $this->assertSame('City council approves new park', $feed->items[0]->title);
        $this->assertSame('park-2026', $feed->items[0]->guid);
        $this->assertSame('2026-11-27T15:04:05+00:00', $feed->items[0]->publishedAt?->format(DATE_ATOM));
        $this->assertSame("Storms expected \u{201C}through the weekend\u{201D}", $feed->items[1]->title);
    }

    public function test_it_reads_atom(): void
    {
        $feed = (new FeedReader)->parse($this->fixture('feeds/atom.xml'));

        $this->assertSame('Atom', $feed?->format);
        $this->assertSame('Example Blog', $feed?->title);
        $this->assertSame('Shipping the new release', $feed?->items[0]->title);
    }

    public function test_it_reads_json_feed(): void
    {
        $feed = (new FeedReader)->parse($this->fixture('feeds/feed.json'));

        $this->assertSame('JSON Feed', $feed?->format);
        $this->assertSame('Hello from JSON Feed', $feed?->items[0]->title);
    }

    public function test_anything_else_is_not_a_feed(): void
    {
        $reader = new FeedReader;

        $this->assertNull($reader->parse(''));
        $this->assertNull($reader->parse($this->fixture('feeds/plain.html')));
        $this->assertNull($reader->parse('{"hello": "world"}'));
        $this->assertNull($reader->parse('<?xml version="1.0"?><note>Not a feed</note>'));
    }
}
