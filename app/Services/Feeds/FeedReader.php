<?php

declare(strict_types=1);

namespace App\Services\Feeds;

use DateTimeImmutable;
use FeedIo\Feed;
use FeedIo\Feed\ItemInterface;
use FeedIo\Reader\Document;
use FeedIo\Specification;
use Psr\Log\NullLogger;
use Throwable;

/**
 * Parses RSS 2.0, RSS 1.0 (RDF), Atom and JSON Feed with feed-io. Downloading is done
 * separately by SafeHttpClient, so feed-io never makes network requests itself.
 */
final class FeedReader
{
    private const array FORMAT_NAMES = ['json' => 'JSON Feed', 'atom' => 'Atom', 'rss' => 'RSS', 'rdf' => 'RSS 1.0'];

    /**
     * @return FeedSnapshot|null null when the content isn't a feed this can read.
     */
    public function parse(string $content): ?FeedSnapshot
    {
        $content = trim($content);

        if ($content === '') {
            return null;
        }

        $specification = new Specification(new NullLogger);
        $document = new Document($content);

        foreach ($specification->getAllStandards() as $name => $standard) {
            try {
                if (! $standard->canHandle($document)) {
                    continue;
                }

                $feed = $specification
                    ->newParser($standard->getSyntaxFormat(), $standard)
                    ->parse($document, new Feed);
            } catch (Throwable) {
                continue;
            }

            return new FeedSnapshot(
                format: self::FORMAT_NAMES[$name] ?? strtoupper((string) $name),
                title: $this->clean($feed->getTitle()),
                siteUrl: $feed->getLink() ?: $feed->getHomePageUrl(),
                description: $this->clean($feed->getDescription()),
                imageUrl: $feed->getLogo(),
                items: $this->items($feed),
            );
        }

        return null;
    }

    /**
     * @return list<FeedItemSnapshot>
     */
    private function items(Feed $feed): array
    {
        $items = [];

        /** @var ItemInterface $item */
        foreach ($feed as $item) {
            $title = $this->clean($item->getTitle());

            if ($title === null) {
                continue;
            }

            $published = $item->getLastModified();

            $items[] = new FeedItemSnapshot(
                title: $title,
                link: $item->getLink(),
                guid: $item->getPublicId(),
                publishedAt: $published ? DateTimeImmutable::createFromMutable($published) : null,
            );
        }

        return $items;
    }

    private function clean(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        return $text === '' ? null : $text;
    }
}
