<?php

declare(strict_types=1);

use App\Http\Controllers\CalendarSourceController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceTokenController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\FeedLookupController;
use App\Http\Controllers\InterruptionController;
use App\Http\Controllers\NewsSourceController;
use App\Http\Controllers\NewsSourceLogoController;
use App\Http\Controllers\PlaceSearchController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\RecentlyDeletedController;
use App\Http\Controllers\ScheduleBlockController;
use App\Http\Controllers\ScreenController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\SlideController;
use App\Http\Controllers\WeatherAlertSourceController;
use App\Services\RecentlyDeletedService;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;

/*
| The web UI for managing screens and their content. Login, logout, password reset and
| the account update routes (PUT /user/profile-information, PUT /user/password) are
| registered by Fortify (see config/fortify.php).
*/

Route::redirect('/', '/screens');

// Public API reference: no sign-in needed.
Route::get('docs', [DocsController::class, 'show'])->name('docs');
Route::get('docs/openapi.yaml', [DocsController::class, 'openapi'])->name('docs.openapi');
Route::get('docs/postman.json', [DocsController::class, 'postman'])->name('docs.postman');

// AuthenticateSession signs a session out when the account's password has changed
// since it signed in (from another browser, for example).
Route::middleware(['auth', AuthenticateSession::class])->group(function (): void {
    // The home page after signing in (Fortify's "home" and Laravel's guest redirect).
    Route::redirect('dashboard', '/screens')->name('dashboard');

    Route::resource('screens', ScreenController::class)->except('show');

    // A screen's devices. scopeBindings: a device must belong to the screen in the URL.
    Route::scopeBindings()->prefix('screens/{screen}/devices')->name('screens.devices.')->group(function (): void {
        Route::post('/', [DeviceController::class, 'store'])->name('store');
        Route::patch('{device}', [DeviceController::class, 'update'])->name('update');
        Route::delete('{device}', [DeviceController::class, 'destroy'])->name('destroy');
        Route::post('{device}/token', DeviceTokenController::class)->name('token');
    });

    Route::scopeBindings()->prefix('screens/{screen}/schedule')->name('screens.schedule.')->group(function (): void {
        Route::post('/', [ScheduleBlockController::class, 'store'])->name('store');
        Route::put('{scheduleBlock}', [ScheduleBlockController::class, 'update'])->name('update');
        Route::delete('{scheduleBlock}', [ScheduleBlockController::class, 'destroy'])->name('destroy');
    });

    Route::resource('playlists', PlaylistController::class)->except(['show', 'create']);

    Route::resource('slides', SlideController::class)->except('show');

    Route::resource('interruptions', InterruptionController::class)->except('show');

    Route::get('recently-deleted', [RecentlyDeletedController::class, 'index'])->name('recently-deleted.index');
    Route::prefix('recently-deleted/{type}/{id}')->name('recently-deleted.')
        ->whereIn('type', array_keys(RecentlyDeletedService::TYPES))
        ->group(function (): void {
            Route::post('restore', [RecentlyDeletedController::class, 'restore'])->name('restore');
            Route::delete('/', [RecentlyDeletedController::class, 'destroy'])->name('destroy');
        });
    Route::post('interruptions/{interruption}/clear', [InterruptionController::class, 'clear'])->name('interruptions.clear');
    Route::resource('weather-alert-sources', WeatherAlertSourceController::class)->except(['index', 'show']);
    Route::resource('calendar-sources', CalendarSourceController::class)->except(['index', 'show']);
    // Fetches a URL someone typed in, so it's rate limited.
    Route::post('calendar-sources/{calendar_source}/refresh', [CalendarSourceController::class, 'refresh'])
        ->middleware('throttle:20,1')
        ->name('calendar-sources.refresh');
    // Asks the National Weather Service, so it's rate limited.
    Route::post('weather-alert-sources/{weather_alert_source}/refresh', [WeatherAlertSourceController::class, 'refresh'])
        ->middleware('throttle:20,1')
        ->name('weather-alert-sources.refresh');

    // Asks Open-Meteo's geocoding API, so it's rate limited.
    Route::post('weather/places', PlaceSearchController::class)
        ->middleware('throttle:30,1')
        ->name('weather.places');

    // Fetches a URL someone typed in, so it's rate limited.
    Route::post('news-sources/lookup', FeedLookupController::class)
        ->middleware('throttle:20,1')
        ->name('news-sources.lookup');
    Route::resource('news-sources', NewsSourceController::class)->except('show');
    Route::post('news-sources/{news_source}/refresh', [NewsSourceController::class, 'refresh'])
        ->middleware('throttle:20,1')
        ->name('news-sources.refresh');
    Route::prefix('news-sources/{news_source}/logo')->name('news-sources.logo.')->controller(NewsSourceLogoController::class)->group(function (): void {
        Route::get('/', 'show')->name('show');
        Route::post('/', 'store')->name('store');
        Route::post('from-url', 'fromUrl')->middleware('throttle:20,1')->name('from-url');
        Route::post('automatic', 'automatic')->middleware('throttle:20,1')->name('automatic');
        Route::put('black-level', 'blackLevel')->name('black-level');
        Route::delete('/', 'destroy')->name('destroy');
    });

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('settings.profile.edit');
});
