<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Device;
use App\Models\Screen;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final class ListDevices extends Command
{
    /**
     * @var string
     */
    protected $signature = 'device:list
                            {screen? : Only devices on the screen with this public ID, such as scr_k3j9mq}
                            {--user= : Only devices on screens owned by the account with this email}';

    /**
     * @var string
     */
    protected $description = 'List physical displays with their public IDs, screen, and when their token was issued and last used';

    public function handle(): int
    {
        // Devices of deleted screens are left out, like their screens.
        $query = Device::query()->whereHas('screen')->with(['screen', 'tokens'])->orderBy('name');

        if ($this->argument('screen') !== null) {
            $screen = Screen::query()->findBySqid((string) $this->argument('screen'));

            if ($screen === null) {
                $this->components->error("No screen with the ID \"{$this->argument('screen')}\". Screen IDs look like scr_k3j9mq.");

                return self::FAILURE;
            }

            $query->whereBelongsTo($screen);
        }

        if ($this->option('user') !== null) {
            $owner = User::query()->where('email', (string) $this->option('user'))->first();

            if ($owner === null) {
                $this->components->error("No account with the email \"{$this->option('user')}\".");

                return self::FAILURE;
            }

            $query->whereHas('screen', fn (Builder $screens) => $screens->whereBelongsTo($owner));
        }

        $devices = $query->get();

        if ($devices->isEmpty()) {
            $this->components->info('No devices yet. Add one with php artisan device:create.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Name', 'Screen', 'Token issued', 'Last used'],
            $devices->map(fn (Device $device): array => [
                $device->sqid,
                $device->name,
                "{$device->screen->name} ({$device->screen->sqid})",
                $this->date($device->tokens->max('created_at')) ?? 'No token',
                $this->date($device->tokens->max('last_used_at')) ?? 'Never',
            ])->all(),
        );

        return self::SUCCESS;
    }

    private function date(?Carbon $at): ?string
    {
        return $at?->toDateTimeString();
    }
}
