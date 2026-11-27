<?php

declare(strict_types=1);

namespace App\Support\Http;

use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Uri\WhatWg\Url;

/**
 * Fetches URLs that users typed in (news feeds) without letting them reach places they
 * shouldn't: the server itself, the home or office network, or cloud metadata services.
 *
 * - Only http and https, on the ports in config('marquee.fetch.allowed_ports').
 * - URLs are parsed with the WHATWG URL standard (what browsers do), so tricks like
 *   "http://0x7f.1/" are normalized to 127.0.0.1 before they're checked.
 * - Every address the host resolves to must be public. The connection is pinned to
 *   the address that was checked, so DNS can't switch it afterwards ("DNS rebinding").
 * - Redirects are followed by hand and every hop is checked again.
 * - Short timeouts, a size limit (the download stops once it's passed), and a Marquee
 *   User-Agent (config('marquee.user_agent')).
 */
final class SafeHttpClient
{
    /**
     * Ranges PHP's FILTER_FLAG_NO_PRIV_RANGE / NO_RES_RANGE don't cover.
     */
    private const array EXTRA_BLOCKED_IPV4 = [
        '100.64.0.0/10',  // carrier-grade NAT
        '192.0.0.0/24',   // IETF protocol assignments
        '198.18.0.0/15',  // benchmarking
    ];

    public function __construct(
        private readonly HostResolver $resolver,
    ) {}

    /**
     * @param  array<string, string>  $headers
     * @param  int|null  $maxBytes  Defaults to marquee.fetch.max_bytes.
     *
     * @throws UnsafeUrlException
     * @throws FetchFailedException
     */
    public function get(string $url, array $headers = [], ?int $maxBytes = null): FetchedResponse
    {
        $maxRedirects = (int) config('marquee.fetch.max_redirects');

        $limit = $maxBytes ?? (int) config('marquee.fetch.max_bytes');

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            [$parsed, $ip] = $this->vet($url);
            $tooLarge = false;

            try {
                $response = Http::withHeaders([...$headers, 'User-Agent' => (string) config('marquee.user_agent')])
                    ->connectTimeout((int) config('marquee.fetch.connect_timeout'))
                    ->timeout((int) config('marquee.fetch.timeout'))
                    ->withOptions([
                        'allow_redirects' => false,
                        'curl' => [CURLOPT_RESOLVE => [$this->pin($parsed, $ip)]],
                        // Abort as soon as the download passes the size limit.
                        'progress' => function (int $expected, int $downloaded) use ($limit, &$tooLarge): void {
                            if ($expected > $limit || $downloaded > $limit) {
                                $tooLarge = true;

                                throw new FetchFailedException('The response is too large.');
                            }
                        },
                    ])
                    ->get($parsed->toAsciiString());
            } catch (ConnectionException|RequestException|TransferException) {
                throw new FetchFailedException($tooLarge
                    ? 'The response is too large.'
                    : "Couldn't connect to {$parsed->getAsciiHost()}.");
            }

            if ($response->redirect() && $response->header('Location') !== '') {
                $next = Url::parse($response->header('Location'), $parsed);

                if ($next === null) {
                    throw new FetchFailedException('The site sent an invalid redirect.');
                }

                $url = $next->toAsciiString();

                continue;
            }

            return new FetchedResponse(
                url: $parsed->toAsciiString(),
                status: $response->status(),
                contentType: $response->header('Content-Type'),
                body: $this->limitedBody($response->body(), $limit),
                etag: $response->header('ETag') ?: null,
                lastModified: $response->header('Last-Modified') ?: null,
            );
        }

        throw new FetchFailedException('The site redirected too many times.');
    }

    /**
     * Check a URL and pick the address to connect to.
     *
     * @return array{Url, string}
     *
     * @throws UnsafeUrlException
     */
    private function vet(string $url): array
    {
        $parsed = Url::parse(trim($url));

        if ($parsed === null) {
            throw new UnsafeUrlException('That isn\'t a valid URL.');
        }

        if (! in_array($parsed->getScheme(), ['http', 'https'], true)) {
            throw new UnsafeUrlException('Only http:// and https:// URLs are supported.');
        }

        if (($parsed->getUsername() ?? '') !== '' || ($parsed->getPassword() ?? '') !== '') {
            throw new UnsafeUrlException('URLs with a username or password aren\'t supported.');
        }

        if (! in_array($this->port($parsed), config('marquee.fetch.allowed_ports'), true)) {
            throw new UnsafeUrlException('That port isn\'t allowed.');
        }

        $host = trim((string) $parsed->getAsciiHost(), '[]');
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : $this->resolver->resolve($host);

        if ($addresses === []) {
            throw new UnsafeUrlException("Couldn't find the site {$host}.");
        }

        foreach ($addresses as $address) {
            if (! $this->isPublic($address)) {
                throw new UnsafeUrlException('That address is on a private or local network, which isn\'t allowed.');
            }
        }

        return [$parsed, $addresses[0]];
    }

    private function port(Url $url): int
    {
        return $url->getPort() ?? ($url->getScheme() === 'https' ? 443 : 80);
    }

    /**
     * A curl "--resolve" entry so the request goes to the address that was checked.
     */
    private function pin(Url $url, string $ip): string
    {
        $address = str_contains($ip, ':') ? "[{$ip}]" : $ip;

        return trim((string) $url->getAsciiHost(), '[]').':'.$this->port($url).':'.$address;
    }

    public function isPublic(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return true;
        }

        $long = ip2long($ip);

        foreach (self::EXTRA_BLOCKED_IPV4 as $cidr) {
            [$network, $bits] = explode('/', $cidr);
            $mask = -1 << (32 - (int) $bits);

            if (($long & $mask) === (ip2long($network) & $mask)) {
                return false;
            }
        }

        return true;
    }

    /**
     * A second check, for responses that arrive without progress reporting.
     *
     * @throws FetchFailedException
     */
    private function limitedBody(string $body, int $limit): string
    {
        if (strlen($body) > $limit) {
            throw new FetchFailedException('The response is too large.');
        }

        return $body;
    }
}
