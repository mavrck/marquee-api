<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\DeviceService;
use App\Services\ScreenService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class CreateScreen extends Command
{
    /**
     * @var string
     */
    protected $signature = 'screen:create
                            {name : The screen\'s name, for example "Office"}
                            {--user= : Email of the account that owns the screen}
                            {--width=256 : Width in pixels}
                            {--height=64 : Height in pixels}
                            {--slug= : URL-friendly identifier (defaults to the slugged name, made unique)}
                            {--timezone=America/New_York : IANA time zone of the screen\'s location}
                            {--device= : Also add a physical display with this name and print its API token}';

    /**
     * @var string
     */
    protected $description = 'Create a screen (the size, time zone and playlist its devices show), optionally with its first device';

    public function handle(ScreenService $screens, DeviceService $devices): int
    {
        $owner = User::query()->where('email', (string) $this->option('user'))->first();

        if ($owner === null) {
            $this->components->error('Pass --user with the email of an existing account.');

            return self::FAILURE;
        }

        $input = [
            'name' => (string) $this->argument('name'),
            // Without --slug, ScreenService makes one from the name, unique for the owner.
            'slug' => $this->option('slug'),
            'width' => $this->option('width'),
            'height' => $this->option('height'),
            'timezone' => (string) $this->option('timezone'),
            'device' => $this->option('device'),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'alpha_dash:ascii', 'max:64', Rule::unique('screens', 'slug')->where('user_id', $owner->id)],
            'width' => ['required', 'integer', 'between:8,4096'],
            'height' => ['required', 'integer', 'between:8,4096'],
            'timezone' => ['required', 'timezone:all'],
            'device' => ['nullable', 'string', 'min:1', 'max:255'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $screen = $screens->create($owner, $input['name'], $input['slug'], (int) $input['width'], (int) $input['height'], $input['timezone']);

        $this->components->info("Created screen \"{$screen->name}\" ({$screen->sqid}, {$screen->width_px} × {$screen->height_px}).");

        if ($input['device'] === null) {
            $this->components->bulletList(["Add a physical display to it: php artisan device:create {$screen->sqid} \"{$screen->name} display\""]);

            return self::SUCCESS;
        }

        $device = $devices->register($screen, $input['device']);
        $token = $devices->issueToken($device);

        $this->components->info("Added device \"{$device->name}\" ({$device->sqid}).");
        $this->components->twoColumnDetail('API token', $token);
        $this->components->warn('Copy the token into the device\'s secrets.h now. It can\'t be shown again.');

        return self::SUCCESS;
    }
}
