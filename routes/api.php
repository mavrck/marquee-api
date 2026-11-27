<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AssetController;
use App\Http\Controllers\Api\V1\ScreenController;
use App\Http\Controllers\Api\V1\ScreenInterruptionsController;
use App\Http\Controllers\Api\V1\ScreenPlaylistController;
use App\Http\Controllers\Api\V1\ScreenViewController;
use Illuminate\Support\Facades\Route;

/*
| Routes in this file are served under /api. Every request must carry a device's
| bearer token: `Authorization: Bearer <token>`. The token identifies the device and so
| its screen; URLs never include an ID for it. See docs/api.md.
*/

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(['auth:sanctum', 'throttle:device-api'])
    ->group(function (): void {
        Route::get('screen', [ScreenController::class, 'show'])->name('screen.show');

        // ETag + 304 Not Modified, so a device can skip re-parsing what hasn't changed.
        Route::middleware('cache.headers:private;no_cache;etag')->group(function (): void {
            Route::get('screen/playlist', ScreenPlaylistController::class)->name('screen.playlist');
            Route::get('screen/views/{item}', ScreenViewController::class)->name('screen.views.show');
            Route::get('screen/interruptions', ScreenInterruptionsController::class)->name('screen.interruptions');
        });

        // Bitmaps are immutable (named by content hash); see AssetController.
        Route::get('assets/{asset}', AssetController::class)->name('assets.show');
    });
