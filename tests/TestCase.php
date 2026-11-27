<?php

declare(strict_types=1);

namespace Tests;

use App\Support\Http\HostResolver;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeHostResolver;

abstract class TestCase extends BaseTestCase
{
    protected FakeHostResolver $dns;

    protected function setUp(): void
    {
        parent::setUp();

        // Tests never touch the network: no real DNS, and any HTTP request a test
        // hasn't faked fails.
        $this->dns = new FakeHostResolver;
        $this->app->instance(HostResolver::class, $this->dns);
        Http::preventStrayRequests();
    }

    protected function fixture(string $path): string
    {
        return (string) file_get_contents(__DIR__.'/Fixtures/'.$path);
    }

    /**
     * A PNG: the left half red, the right half white, on a transparent background.
     */
    protected function pngImage(int $width = 80, int $height = 40): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagefilledrectangle($image, 0, 0, intdiv($width, 2) - 1, $height - 1, imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, intdiv($width, 2), 0, $width - 1, $height - 1, imagecolorallocate($image, 255, 255, 255));

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
