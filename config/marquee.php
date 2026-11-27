<?php

declare(strict_types=1);

return [

    /*
    | How Marquee identifies itself when it fetches feeds and other data from other
    | sites (the HTTP User-Agent header). Add a contact URL if you run a public
    | instance, e.g. "Marquee/0.1 (feed reader; +https://example.com/about)".
    */
    'user_agent' => env('MARQUEE_USER_AGENT', 'Marquee/0.1 (feed reader)'),

    /*
    | Limits for fetching URLs that users enter (news feeds). See
    | App\Support\Http\SafeHttpClient.
    */
    /*
    | Calendar sources (ICS links). Calendars with years of history can be large.
    */
    'calendars' => [
        'max_bytes' => 10_000_000,
    ],

    'fetch' => [
        'connect_timeout' => 3,     // seconds
        'timeout' => 10,            // seconds, whole request
        'max_bytes' => 2_000_000,   // response body
        'max_redirects' => 3,
        'allowed_ports' => [80, 443, 8080, 8443],
    ],

    /*
    | How long fetched data is reused before asking the source again. The last good
    | response is always kept as a fallback for when a source is down.
    */
    'weather' => [
        'cache_seconds' => 600,
    ],

    'api' => [
        // Per device. See the device-api rate limiter in AppServiceProvider.
        'requests_per_minute' => (int) env('MARQUEE_API_REQUESTS_PER_MINUTE', 60),
    ],

    /*
    | News source logos are converted to this many pixels (RGB565). Changing it? Run
    | `php artisan logo:convert` to redo existing logos; each gets a new asset ID, so
    | devices download the new size.
    */
    'logos' => [
        'width' => (int) env('MARQUEE_LOGO_WIDTH', 40),
        'height' => (int) env('MARQUEE_LOGO_HEIGHT', 40),
    ],

    'news' => [
        // How often feeds are re-read. news:collect is scheduled every ten minutes to match.
        'refresh_minutes' => (int) env('MARQUEE_NEWS_REFRESH_MINUTES', 10),
    ],

];
