<?php

declare(strict_types=1);

namespace App\Support\Http;

final readonly class FetchedResponse
{
    public function __construct(
        /** The URL that answered, after any redirects. */
        public string $url,
        public int $status,
        public string $contentType,
        public string $body,
        /** Validators for the next conditional request, if the server sent them. */
        public ?string $etag = null,
        public ?string $lastModified = null,
    ) {}

    public function notModified(): bool
    {
        return $this->status === 304;
    }

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function looksLikeHtml(): bool
    {
        return str_contains(strtolower($this->contentType), 'html')
            || preg_match('/^\s*(<!doctype html|<html)/i', $this->body) === 1;
    }
}
