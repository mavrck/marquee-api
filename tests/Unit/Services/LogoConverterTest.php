<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\Logos\LogoConverter;
use InvalidArgumentException;
use Tests\TestCase;

final class LogoConverterTest extends TestCase
{
    public function test_it_fits_the_image_into_40_by_40_rgb565_on_black(): void
    {
        $result = (new LogoConverter)->convert($this->pngImage(80, 40));

        $this->assertSame(40 * 40 * 2, strlen($result['bitmap']));
        $this->assertSame(0x0000, $this->pixel($result['bitmap'], 0, 0), 'Letterboxed rows are black.');
        $this->assertSame(0xF800, $this->pixel($result['bitmap'], 5, 20), 'Red.');
        $this->assertSame(0xFFFF, $this->pixel($result['bitmap'], 35, 20), 'White.');
        $this->assertStringStartsWith("\x89PNG", $result['preview']);
    }

    public function test_the_black_level_turns_near_black_pixels_off(): void
    {
        $image = imagecreatetruecolor(40, 40);
        imagefill($image, 0, 0, imagecolorallocate($image, 0x28, 0x28, 0x28));
        imagefilledrectangle($image, 10, 10, 29, 29, imagecolorallocate($image, 0xF0, 0xF0, 0xF0));
        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        $converter = new LogoConverter(40, 40);

        $this->assertNotSame(0x0000, $this->pixel($converter->convert($png)['bitmap'], 0, 0), 'Dark grey by default.');
        $this->assertSame(0x0000, $this->pixel($converter->convert($png, 48)['bitmap'], 0, 0), 'Off with a black level.');
        $this->assertNotSame(0x0000, $this->pixel($converter->convert($png, 48)['bitmap'], 20, 20), 'Bright pixels are kept.');
    }

    public function test_the_size_comes_from_config(): void
    {
        config(['marquee.logos.width' => 32, 'marquee.logos.height' => 16]);
        $converter = new LogoConverter;

        $this->assertSame(32 * 16 * 2, strlen($converter->convert($this->pngImage(80, 40))['bitmap']));
        $this->assertSame(32 * 16 * 2, $converter->bytes());
    }

    public function test_an_unusable_size_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LogoConverter(0, 40);
    }

    public function test_anything_but_an_image_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new LogoConverter)->convert('<svg xmlns="http://www.w3.org/2000/svg"/>');
    }

    private function pixel(string $bitmap, int $x, int $y): int
    {
        return unpack('v', substr($bitmap, ($y * 40 + $x) * 2, 2))[1];
    }
}
