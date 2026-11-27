<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Http\Request;

/**
 * The templates a device's firmware can draw, from its X-Matrix-Templates header:
 * "weather.today@1, weather.forecast@1, news.headlines@1". Without the header, every
 * template is assumed to be supported.
 */
final readonly class SupportedTemplates
{
    public const string HEADER = 'X-Matrix-Templates';

    /**
     * @param  array<string, list<int>>|null  $versions  Template key => supported versions; null = all.
     */
    private function __construct(
        private ?array $versions,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $header = trim((string) $request->header(self::HEADER));

        if ($header === '') {
            return new self(null);
        }

        $versions = [];

        foreach (explode(',', $header) as $entry) {
            if (preg_match('/^\s*([a-z0-9_.-]+)@(\d+)\s*$/i', $entry, $match) === 1) {
                $versions[strtolower($match[1])][] = (int) $match[2];
            }
        }

        return new self($versions);
    }

    public function supports(string $template, int $version): bool
    {
        return $this->versions === null || in_array($version, $this->versions[$template] ?? [], true);
    }
}
