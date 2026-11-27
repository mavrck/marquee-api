<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Registration is turned off in the web UI, so accounts are created here.
 */
final class CreateUser extends Command
{
    /**
     * @var string
     */
    protected $signature = 'user:create
                            {--name= : The user\'s name}
                            {--email= : The email address used to sign in}';

    /**
     * @var string
     */
    protected $description = 'Create a user who can sign in to the web UI';

    public function handle(CreatesNewUsers $creator): int
    {
        $name = $this->option('name') ?? text('Name', required: true);
        $email = $this->option('email') ?? text('Email', required: true);
        $password = password('Password', required: true);
        $confirmation = password('Confirm password', required: true);

        try {
            $user = $creator->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $confirmation,
            ]);
        } catch (ValidationException $e) {
            foreach ($e->validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $this->components->info("Created {$user->email}.");

        return self::SUCCESS;
    }
}
