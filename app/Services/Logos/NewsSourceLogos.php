<?php

declare(strict_types=1);

namespace App\Services\Logos;

use App\Enums\LogoSource;
use App\Models\NewsSource;
use App\Services\Feeds\FeedLookupException;
use App\Services\Feeds\FeedLookupService;
use App\Support\Http\FetchFailedException;
use App\Support\Http\SafeHttpClient;
use App\Support\Http\UnsafeUrlException;
use Dom\HTMLDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;
use Uri\WhatWg\Url;

/**
 * A news source's logo: the original image, plus the converted bitmap devices draw
 * (served at /api/v1/assets/{hash}) and a PNG preview for the web UI, on the private
 * local disk under logos/.
 *
 * Found automatically from the feed's image, then the website's icons; or chosen by the
 * user (an upload or an image URL), which automatic lookups never replace.
 */
final class NewsSourceLogos
{
    private const string IMAGE_ACCEPT = 'image/png, image/webp, image/jpeg, image/gif;q=0.8, image/*;q=0.5';

    public function __construct(
        private readonly LogoConverter $converter,
        private readonly SafeHttpClient $http,
        private readonly FeedLookupService $feeds,
    ) {}

    /**
     * @throws ValidationException
     */
    public function upload(NewsSource $source, UploadedFile $file): void
    {
        $this->save($source, (string) $file->get(), LogoSource::Upload, 'logo');
    }

    /**
     * Use an image at a URL the user gave.
     *
     * @throws ValidationException
     */
    public function fromImageUrl(NewsSource $source, string $url): void
    {
        $image = $this->download($url);

        if ($image === null) {
            throw ValidationException::withMessages(['logo_url' => 'Couldn\'t download an image from that URL.']);
        }

        $this->save($source, $image, LogoSource::Url, 'logo_url');
    }

    /**
     * Find a logo without the user: the feed's image, then the website's icons. A logo
     * the user chose is kept unless $replaceChosen.
     *
     * @return LogoSource|null Where the logo came from (Feed or Site), or null if none was found.
     */
    public function findAutomatically(NewsSource $source, ?string $feedImageUrl, bool $replaceChosen = false): ?LogoSource
    {
        if (! $replaceChosen && $this->isChosenByUser($source)) {
            return null;
        }

        $source->forceFill(['logo_checked_at' => now()])->save();

        $candidates = [
            ...($feedImageUrl ? [[$feedImageUrl, LogoSource::Feed]] : []),
            ...array_map(fn (string $url): array => [$url, LogoSource::Site], $this->siteIcons($source->site_url ?? $source->feed_url)),
        ];

        foreach ($candidates as [$url, $from]) {
            $image = $this->download($url);

            if ($image === null) {
                continue;
            }

            try {
                $this->save($source, $image, $from, 'logo');

                return $from;
            } catch (ValidationException) {
                // Not an image GD can read (an SVG or an old-style .ico): try the next one.
            }
        }

        return null;
    }

    /**
     * Like findAutomatically(), reading the feed first for its image. A feed that can't
     * be read now still leaves the website's icons to try.
     */
    public function findAutomaticallyFromFeed(NewsSource $source, bool $replaceChosen = false): ?LogoSource
    {
        if (! $replaceChosen && $this->isChosenByUser($source)) {
            return null;
        }

        try {
            $feedImage = $this->feeds->lookup($source->feed_url)->feed->imageUrl;
        } catch (FeedLookupException) {
            $feedImage = null;
        }

        return $this->findAutomatically($source, $feedImage, $replaceChosen);
    }

    /**
     * Set how dark a pixel must be to be turned off, and convert the logo again.
     *
     * @throws ValidationException
     */
    public function setBlackLevel(NewsSource $source, int $level): void
    {
        $source->forceFill(['logo_black_level' => $level])->save();
        $this->reconvert($source);
    }

    /**
     * Whether the source's bitmap is at the configured size (false if it has no logo,
     * or its bitmap file is missing).
     */
    public function isCurrentSize(NewsSource $source): bool
    {
        if ($source->logo_hash === null) {
            return false;
        }

        $disk = Storage::disk('local');
        $path = $this->bitmapPath($source->logo_hash);

        return $disk->exists($path) && $disk->size($path) === $this->converter->bytes();
    }

    /**
     * Convert the logo again from its original image (after the configured size changes).
     *
     * @throws ValidationException
     */
    public function reconvert(NewsSource $source): bool
    {
        if ($source->logo_path === null || ! Storage::disk('local')->exists($source->logo_path)) {
            return false;
        }

        $this->save($source, (string) Storage::disk('local')->get($source->logo_path), $source->logo_source ?? LogoSource::Upload, 'logo');

        return true;
    }

    public function isChosenByUser(NewsSource $source): bool
    {
        return $source->logo_source?->isChosenByUser() ?? false;
    }

    public function remove(NewsSource $source): void
    {
        $this->deleteFiles($source);
        $source->forceFill(['logo_path' => null, 'logo_hash' => null, 'logo_source' => null])->save();
    }

    public function bitmapPath(string $hash): string
    {
        return "logos/{$hash}.rgb565";
    }

    public function previewPath(string $hash): string
    {
        return "logos/{$hash}.png";
    }

    /**
     * Icons a website advertises, best first: apple-touch-icon (usually 180 px), then
     * <link rel="icon"> by size, then /favicon.ico. SVG icons are skipped.
     *
     * @return list<string>
     */
    private function siteIcons(string $siteUrl): array
    {
        $base = Url::parse($siteUrl);

        if ($base === null) {
            return [];
        }

        $home = Url::parse('/', $base)?->toAsciiString();
        $icons = [];

        try {
            $page = $home ? $this->http->get($home, ['Accept' => 'text/html']) : null;

            if ($page?->successful() && $page->looksLikeHtml()) {
                $document = HTMLDocument::createFromString($page->body, LIBXML_NOERROR);
                $pageUrl = Url::parse($page->url);

                foreach ($document->querySelectorAll('link[rel][href]') as $link) {
                    $rel = strtolower((string) $link->getAttribute('rel'));
                    $href = (string) $link->getAttribute('href');

                    if (! preg_match('/(^|\s)(icon|apple-touch-icon(-precomposed)?)(\s|$)/', $rel)
                        || str_contains(strtolower((string) $link->getAttribute('type')), 'svg')
                        || preg_match('/\.svg(\?|$)/i', $href)) {
                        continue;
                    }

                    $url = Url::parse($href, $pageUrl)?->toAsciiString();
                    $size = (int) strtok((string) $link->getAttribute('sizes'), 'x');

                    if ($url !== null) {
                        $icons[$url] = (str_contains($rel, 'apple-touch-icon') ? 10_000 : 0) + $size;
                    }
                }
            }
        } catch (FetchFailedException|UnsafeUrlException) {
            // No page to read: fall back to /favicon.ico.
        } catch (Throwable $e) {
            // A page the HTML parser can't handle shouldn't stop the lookup, but it's
            // reported so a real bug doesn't go unnoticed.
            report($e);
        }

        arsort($icons);

        if ($favicon = Url::parse('/favicon.ico', $base)?->toAsciiString()) {
            $icons[$favicon] ??= -1;
        }

        return array_keys($icons);
    }

    private function download(string $url): ?string
    {
        try {
            $response = $this->http->get($url, ['Accept' => self::IMAGE_ACCEPT]);

            return $response->successful() && $response->body !== '' ? $response->body : null;
        } catch (FetchFailedException|UnsafeUrlException) {
            return null;
        }
    }

    /**
     * @throws ValidationException
     */
    private function save(NewsSource $source, string $image, LogoSource $from, string $field): void
    {
        try {
            $converted = $this->converter->convert($image, (int) $source->logo_black_level);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([$field => $e->getMessage()]);
        }

        // The size is part of the ID, so a resized logo always gets a new URL.
        $hash = substr(sha1("{$this->converter->width}x{$this->converter->height}:".$converted->bitmap), 0, 16);
        $disk = Storage::disk('local');

        // The same pixels as now (a re-check found the same icon): nothing to change.
        if ($hash === $source->logo_hash && $disk->exists($this->bitmapPath($hash))) {
            $source->forceFill(['logo_source' => $from])->save();

            return;
        }

        $this->deleteFiles($source);
        $disk->put($original = "logos/originals/{$source->id}-{$hash}", $image);
        $disk->put($this->bitmapPath($hash), $converted->bitmap);
        $disk->put($this->previewPath($hash), $converted->preview);

        $source->forceFill(['logo_path' => $original, 'logo_hash' => $hash, 'logo_source' => $from])->save();
    }

    /**
     * Remove the logo's files from disk (the source's columns are left as they are).
     */
    public function deleteFiles(NewsSource $source): void
    {
        $disk = Storage::disk('local');

        if ($source->logo_path) {
            $disk->delete($source->logo_path);
        }

        // The bitmap may be shared with another source using the same image.
        if ($source->logo_hash && ! NewsSource::query()->where('logo_hash', $source->logo_hash)->whereKeyNot($source->id)->exists()) {
            $disk->delete([$this->bitmapPath($source->logo_hash), $this->previewPath($source->logo_hash)]);
        }
    }
}
