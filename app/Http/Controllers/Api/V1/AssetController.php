<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\NewsSource;
use App\Services\Logos\LogoConverter;
use App\Services\Logos\NewsSourceLogos;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Raw bitmaps for devices (news source logos), named by a hash of their contents. A
 * changed logo gets a new hash, so each URL can be cached forever.
 */
final class AssetController extends Controller
{
    public function __invoke(string $asset, NewsSourceLogos $logos, LogoConverter $converter): Response
    {
        /** @var Device $device */
        $device = request()->user();

        // Only logos of the device's own account.
        $owned = preg_match('/^[0-9a-f]{16}$/', $asset) === 1 && NewsSource::query()
            ->where('user_id', $device->screen->user_id)
            ->where('logo_hash', $asset)
            ->exists();

        if (! $owned || ! Storage::disk('local')->exists($logos->bitmapPath($asset))) {
            throw new NotFoundHttpException('No such asset.');
        }

        return response(Storage::disk('local')->get($logos->bitmapPath($asset)), 200, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, max-age=31536000, immutable',
            'ETag' => "\"{$asset}\"",
            'X-Asset-Format' => LogoConverter::FORMAT,
            'X-Asset-Width' => (string) $converter->width,
            'X-Asset-Height' => (string) $converter->height,
        ]);
    }
}
