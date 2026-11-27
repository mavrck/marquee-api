<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Screen;
use App\Models\User;
use Illuminate\Console\Command;

final class ListScreens extends Command
{
    /**
     * @var string
     */
    protected $signature = 'screen:list
                            {--user= : Only screens owned by the account with this email}';

    /**
     * @var string
     */
    protected $description = 'List screens with their public IDs, size, playlist and number of devices';

    public function handle(): int
    {
        $query = Screen::query()->with(['user', 'playlist'])->withCount('devices')->orderBy('name');

        if ($this->option('user') !== null) {
            $owner = User::query()->where('email', (string) $this->option('user'))->first();

            if ($owner === null) {
                $this->components->error("No account with the email \"{$this->option('user')}\".");

                return self::FAILURE;
            }

            $query->whereBelongsTo($owner);
        }

        $screens = $query->get();

        if ($screens->isEmpty()) {
            $this->components->info('No screens yet. Create one with php artisan screen:create.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Name', 'Owner', 'Size', 'Time zone', 'Playlist', 'Devices'],
            $screens->map(fn (Screen $screen): array => [
                $screen->sqid,
                $screen->name,
                $screen->user->email,
                "{$screen->width_px} × {$screen->height_px}",
                $screen->timezone,
                $screen->playlist ? "{$screen->playlist->name} ({$screen->playlist->sqid})" : '—',
                $screen->devices_count,
            ])->all(),
        );

        return self::SUCCESS;
    }
}
