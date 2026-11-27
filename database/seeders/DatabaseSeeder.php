<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Services\DeviceService;
use App\Services\PlaylistService;
use App\Services\ScreenService;
use App\Services\SlideService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed local development data: a user with one screen, one device on it, and a demo
     * playlist. Device tokens aren't seeded; issue one with device:rotate-token.
     * Safe to run again; it skips users who already have screens.
     */
    public function run(ScreenService $screens, DeviceService $devices, PlaylistService $playlists, SlideService $slides): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => 'password'],
        );

        if ($user->screens()->exists()) {
            return;
        }

        $sources = collect([
            ['name' => 'Ars Technica', 'feed_url' => 'https://feeds.arstechnica.com/arstechnica/index', 'site_url' => 'https://arstechnica.com', 'accent_color' => '#FF5A23'],
            ['name' => 'CBS News', 'feed_url' => 'https://www.cbsnews.com/latest/rss/main', 'site_url' => 'https://www.cbsnews.com', 'accent_color' => '#5AA0FF'],
            ['name' => 'WLWT 5 Cincinnati', 'feed_url' => 'https://www.wlwt.com/local-news-rss', 'site_url' => 'https://www.wlwt.com', 'accent_color' => '#F0BE50'],
        ])->map(fn (array $source) => $user->newsSources()->create($source));

        $location = ['name' => 'CINCINNATI', 'latitude' => 39.1015, 'longitude' => -84.5125];

        $today = $slides->create($user, 'Cincinnati weather today', 'weather.today', ['location' => $location]);
        $week = $slides->create($user, 'Cincinnati 7-day forecast', 'weather.forecast', ['location' => $location]);
        $news = $slides->create($user, 'Headlines', 'news.headlines', [
            'news_source_ids' => $sources->pluck('id')->all(),
        ]);

        $playlist = $playlists->create($user, 'Everyday');
        $playlists->appendSlide($playlist, $today, 30);
        $playlists->appendSlide($playlist, $news, 120);
        $playlists->appendSlide($playlist, $week, 20);

        $office = $screens->create($user, 'Office', 'office', 256, 64, 'America/New_York');
        $screens->assignPlaylist($office, $playlist);
        $devices->register($office, 'Office display');
    }
}
