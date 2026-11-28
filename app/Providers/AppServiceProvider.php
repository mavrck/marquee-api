<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Device;
use App\Support\Http\DnsHostResolver;
use App\Support\Http\HostResolver;
use App\Templates\CityClocksTemplate;
use App\Templates\MessageScrollTemplate;
use App\Templates\MonitorSiteTemplate;
use App\Templates\NewsHeadlinesTemplate;
use App\Templates\TemplateRegistry;
use App\Templates\WeatherForecastTemplate;
use App\Templates\WeatherTodayTemplate;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(HostResolver::class, DnsHostResolver::class);

        $this->app->singleton(TemplateRegistry::class, fn (): TemplateRegistry => new TemplateRegistry([
            new WeatherTodayTemplate,
            new WeatherForecastTemplate,
            new NewsHeadlinesTemplate,
            new MessageScrollTemplate,
            new MonitorSiteTemplate,
            new CityClocksTemplate,
        ]));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Outside production, fail loudly on mistakes Eloquent would otherwise hide:
        // attributes silently dropped by mass assignment, lazy loading (N+1 queries),
        // and reading attributes that weren't selected.
        Model::shouldBeStrict(! $this->app->isProduction());

        // A device normally makes a few requests a minute (one playlist per loop, one
        // view per slide). Limited per device, or per IP before authentication.
        RateLimiter::for('device-api', function (Request $request): Limit {
            $device = $request->user();

            return Limit::perMinute((int) config('marquee.api.requests_per_minute'))
                ->by($device instanceof Device ? "device:{$device->id}" : "ip:{$request->ip()}");
        });

        // A device whose screen is deleted (and so can still be restored) can't sign in.
        Sanctum::authenticateAccessTokensUsing(
            fn (PersonalAccessToken $token, bool $isValid): bool => $isValid
                && (! $token->tokenable instanceof Device || $token->tokenable->screen()->exists()),
        );
    }
}
