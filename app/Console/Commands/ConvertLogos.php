<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\NewsSource;
use App\Services\Logos\NewsSourceLogos;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

/**
 * Re-converts news source logos from their original images, for after the logo size
 * (config('marquee.logos')) changes.
 */
final class ConvertLogos extends Command
{
    /**
     * @var string
     */
    protected $signature = 'logo:convert {--all : Also redo logos already at the configured size}';

    /**
     * @var string
     */
    protected $description = 'Convert news source logos to the configured size';

    public function handle(NewsSourceLogos $logos): int
    {
        $width = (int) config('marquee.logos.width');
        $height = (int) config('marquee.logos.height');
        $converted = 0;

        foreach (NewsSource::query()->whereNotNull('logo_hash')->lazyById() as $source) {
            if (! $this->option('all') && $logos->isCurrentSize($source)) {
                continue;
            }

            try {
                $ok = $logos->reconvert($source);
            } catch (ValidationException) {
                $ok = false;
            }

            $ok ? $converted++ : $this->components->warn("{$source->name}: the original image is missing or unreadable. Upload the logo again.");
        }

        $this->components->info("Converted {$converted} ".($converted === 1 ? 'logo' : 'logos')." to {$width} × {$height}.");

        return self::SUCCESS;
    }
}
