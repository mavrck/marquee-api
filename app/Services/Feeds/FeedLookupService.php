<?php

declare(strict_types=1);

namespace App\Services\Feeds;

use App\Support\Http\FetchedResponse;
use App\Support\Http\FetchFailedException;
use App\Support\Http\SafeHttpClient;
use App\Support\Http\UnsafeUrlException;
use Dom\HTMLDocument;
use Throwable;
use Uri\WhatWg\Url;

/**
 * Turns a URL someone entered into a working feed: either the URL is a feed, or it's a
 * web page that advertises one with <link rel="alternate" type="application/rss+xml">.
 */
final class FeedLookupService
{
    private const string ACCEPT = 'application/rss+xml, application/atom+xml, application/feed+json, '
        .'application/xml;q=0.9, text/xml;q=0.9, application/json;q=0.8, text/html;q=0.7, */*;q=0.5';

    private const array FEED_TYPES = [
        'application/rss+xml',
        'application/atom+xml',
        'application/feed+json',
        'application/rdf+xml',
    ];

    /**
     * How many feed links advertised by a page to try.
     */
    private const int MAX_CANDIDATES = 3;

    public function __construct(
        private readonly SafeHttpClient $http,
        private readonly FeedReader $reader,
    ) {}

    /**
     * @throws FeedLookupException
     */
    public function lookup(string $url): FeedLookup
    {
        $response = $this->fetch($url);

        if (($feed = $this->reader->parse($response->body)) !== null) {
            return new FeedLookup($response->url, $feed, discovered: false);
        }

        if (! $response->looksLikeHtml()) {
            throw new FeedLookupException('That URL isn\'t an RSS or Atom feed.');
        }

        foreach (array_slice($this->discover($response), 0, self::MAX_CANDIDATES) as $candidate) {
            try {
                $candidateResponse = $this->fetch($candidate);
            } catch (FeedLookupException) {
                continue;
            }

            if (($feed = $this->reader->parse($candidateResponse->body)) !== null) {
                return new FeedLookup($candidateResponse->url, $feed, discovered: true);
            }
        }

        throw new FeedLookupException('That page isn\'t a feed, and it doesn\'t link to an RSS or Atom feed.');
    }

    /**
     * @throws FeedLookupException
     */
    private function fetch(string $url): FetchedResponse
    {
        try {
            $response = $this->http->get($url, ['Accept' => self::ACCEPT]);
        } catch (UnsafeUrlException|FetchFailedException $e) {
            throw new FeedLookupException($e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            throw new FeedLookupException("The site answered with HTTP {$response->status}.");
        }

        return $response;
    }

    /**
     * Feed URLs a web page advertises, resolved against the page's URL.
     *
     * @return list<string>
     */
    private function discover(FetchedResponse $page): array
    {
        try {
            $document = HTMLDocument::createFromString($page->body, LIBXML_NOERROR);
        } catch (Throwable) {
            return [];
        }

        $base = Url::parse($page->url);
        $found = [];

        foreach ($document->querySelectorAll('link[rel~="alternate" i][href]') as $link) {
            $type = strtolower(trim((string) $link->getAttribute('type')));

            if (! in_array($type, self::FEED_TYPES, true)) {
                continue;
            }

            $resolved = Url::parse((string) $link->getAttribute('href'), $base);

            if ($resolved !== null) {
                $found[] = $resolved->toAsciiString();
            }
        }

        return array_values(array_unique($found));
    }
}
