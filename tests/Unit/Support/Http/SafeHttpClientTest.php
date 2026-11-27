<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Http;

use App\Support\Http\FetchFailedException;
use App\Support\Http\SafeHttpClient;
use App\Support\Http\UnsafeUrlException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class SafeHttpClientTest extends TestCase
{
    private SafeHttpClient $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = app(SafeHttpClient::class);
    }

    public function test_it_fetches_a_public_url_and_identifies_itself_as_marquee(): void
    {
        Http::fake(['https://news.example.com/feed' => Http::response('<rss/>', 200, ['Content-Type' => 'application/rss+xml'])]);

        $response = $this->client->get('https://news.example.com/feed');

        $this->assertSame(200, $response->status);
        $this->assertSame('<rss/>', $response->body);
        Http::assertSent(fn (Request $request): bool => str_starts_with($request->header('User-Agent')[0], 'Marquee/'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsafeUrls(): array
    {
        return [
            'loopback' => ['http://127.0.0.1/feed'],
            'loopback in hex' => ['http://0x7f.1/feed'],
            'loopback as a decimal number' => ['http://2130706433/feed'],
            'unspecified' => ['http://0.0.0.0/feed'],
            'private 10/8' => ['http://10.0.0.5/feed'],
            'private 172.16/12' => ['http://172.20.0.3/feed'],
            'private 192.168/16' => ['http://192.168.1.1/feed'],
            'link-local / cloud metadata' => ['http://169.254.169.254/latest/meta-data/'],
            'carrier-grade NAT' => ['http://100.64.1.1/feed'],
            'IPv6 loopback' => ['http://[::1]/feed'],
            'IPv6 unique local' => ['http://[fd00::1]/feed'],
            'IPv6 link-local' => ['http://[fe80::1]/feed'],
            'IPv4-mapped IPv6 loopback' => ['http://[::ffff:127.0.0.1]/feed'],
            'not http' => ['ftp://news.example.com/feed'],
            'a local file' => ['file:///etc/passwd'],
            'credentials in the URL' => ['https://user:secret@news.example.com/feed'],
            'unusual port' => ['https://news.example.com:6379/'],
            'not a URL' => ['not a url'],
        ];
    }

    #[DataProvider('unsafeUrls')]
    public function test_unsafe_urls_are_refused_without_any_request(string $url): void
    {
        Http::fake();

        try {
            $this->client->get($url);
            $this->fail("Expected {$url} to be refused.");
        } catch (UnsafeUrlException) {
            Http::assertNothingSent();
        }
    }

    public function test_a_host_name_that_resolves_to_a_private_address_is_refused(): void
    {
        Http::fake();
        $this->dns->hosts['intranet.example.com'] = ['10.1.2.3'];

        $this->expectException(UnsafeUrlException::class);

        $this->client->get('https://intranet.example.com/feed');
    }

    public function test_a_host_with_any_private_address_among_its_records_is_refused(): void
    {
        Http::fake();
        $this->dns->hosts['mixed.example.com'] = ['93.184.215.14', '127.0.0.1'];

        $this->expectException(UnsafeUrlException::class);

        $this->client->get('https://mixed.example.com/feed');
    }

    public function test_a_host_that_does_not_resolve_is_refused(): void
    {
        Http::fake();
        $this->dns->hosts['nowhere.example.com'] = [];

        $this->expectException(UnsafeUrlException::class);

        $this->client->get('https://nowhere.example.com/feed');
    }

    public function test_redirects_are_followed_and_checked(): void
    {
        Http::fake([
            'http://news.example.com/feed' => Http::response('', 301, ['Location' => 'https://news.example.com/feed.xml']),
            'https://news.example.com/feed.xml' => Http::response('<rss/>'),
        ]);

        $response = $this->client->get('http://news.example.com/feed');

        $this->assertSame('https://news.example.com/feed.xml', $response->url);
    }

    public function test_a_redirect_to_a_private_address_is_refused(): void
    {
        Http::fake([
            'https://news.example.com/feed' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data/']),
        ]);

        $this->expectException(UnsafeUrlException::class);

        $this->client->get('https://news.example.com/feed');
    }

    public function test_too_many_redirects_fail(): void
    {
        Http::fake(['*' => Http::response('', 302, ['Location' => 'https://news.example.com/again'])]);

        $this->expectException(FetchFailedException::class);
        $this->expectExceptionMessage('redirected too many times');

        $this->client->get('https://news.example.com/feed');
    }

    public function test_a_response_over_the_size_limit_fails(): void
    {
        config(['marquee.fetch.max_bytes' => 10]);
        Http::fake(['*' => Http::response(str_repeat('x', 11))]);

        $this->expectException(FetchFailedException::class);
        $this->expectExceptionMessage('too large');

        $this->client->get('https://news.example.com/feed');
    }

    public function test_the_public_address_check(): void
    {
        $this->assertTrue($this->client->isPublic('93.184.215.14'));
        $this->assertTrue($this->client->isPublic('2606:2800:220:1:248:1893:25c8:1946'));
        $this->assertFalse($this->client->isPublic('198.18.0.1'));
        $this->assertFalse($this->client->isPublic('192.0.0.8'));
    }
}
