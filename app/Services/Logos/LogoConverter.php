<?php

declare(strict_types=1);

namespace App\Services\Logos;

use GdImage;
use InvalidArgumentException;

/**
 * Turns an image into what the firmware draws: width × height pixels of little-endian
 * RGB565, scaled to fit and centred on black (transparent areas become black, as the
 * unlit LEDs are). The size is config('marquee.logos'), 40 × 40 by default. Uses PHP's
 * built-in GD; replaces the firmware project's png_to_rgb565.py.
 */
final class LogoConverter
{
    public const string FORMAT = 'rgb565le';

    public readonly int $width;

    public readonly int $height;

    public function __construct(?int $width = null, ?int $height = null)
    {
        $this->width = $width ?? (int) config('marquee.logos.width');
        $this->height = $height ?? (int) config('marquee.logos.height');

        if ($this->width < 1 || $this->height < 1 || $this->width > 256 || $this->height > 256) {
            throw new InvalidArgumentException("Logo size must be 1–256 pixels each way, not {$this->width} × {$this->height}.");
        }
    }

    /**
     * The size of a converted bitmap in bytes (2 per pixel).
     */
    public function bytes(): int
    {
        return $this->width * $this->height * 2;
    }

    /**
     * @param  int  $blackLevel  Pixels whose brightest channel is at or below this (0–255) become
     *                           pure black, for logos on a near-black background (0 = off).
     * @return array{bitmap: string, preview: string} The RGB565 bytes and a PNG of the same pixels.
     *
     * @throws InvalidArgumentException when the data isn't an image GD can read.
     */
    public function convert(string $image, int $blackLevel = 0): array
    {
        $source = @imagecreatefromstring($image);

        if (! $source instanceof GdImage) {
            throw new InvalidArgumentException('That isn\'t an image Marquee can read (use PNG, JPEG, WebP or GIF).');
        }

        $canvas = $this->fit($source);

        if ($blackLevel > 0) {
            $this->crushBlacks($canvas, min(255, $blackLevel));
        }

        return ['bitmap' => $this->rgb565($canvas), 'preview' => $this->png($canvas)];
    }

    private function fit(GdImage $source): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min($this->width / $width, $this->height / $height);
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($this->width, $this->height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 0, 0, 0));
        imagealphablending($canvas, true);

        imagecopyresampled(
            $canvas,
            $source,
            intdiv($this->width - $targetWidth, 2),
            intdiv($this->height - $targetHeight, 2),
            0,
            0,
            $targetWidth,
            $targetHeight,
            $width,
            $height,
        );

        return $canvas;
    }

    private function crushBlacks(GdImage $canvas, int $level): void
    {
        for ($y = 0; $y < $this->height; $y++) {
            for ($x = 0; $x < $this->width; $x++) {
                $rgb = imagecolorat($canvas, $x, $y);

                if (max(($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF) <= $level) {
                    imagesetpixel($canvas, $x, $y, 0);
                }
            }
        }
    }

    private function rgb565(GdImage $canvas): string
    {
        $bytes = '';

        for ($y = 0; $y < $this->height; $y++) {
            for ($x = 0; $x < $this->width; $x++) {
                $rgb = imagecolorat($canvas, $x, $y);
                $value = ((($rgb >> 16) & 0xF8) << 8) | ((($rgb >> 8) & 0xFC) << 3) | (($rgb & 0xFF) >> 3);
                $bytes .= pack('v', $value);
            }
        }

        return $bytes;
    }

    private function png(GdImage $canvas): string
    {
        ob_start();
        imagepng($canvas);

        return (string) ob_get_clean();
    }
}
