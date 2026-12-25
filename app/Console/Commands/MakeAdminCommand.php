<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Accounts\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * The only way to make an admin: an admin account can never be created from
 * the website (DESIGN section 7). They must turn on two-factor sign-in
 * before the admin area opens.
 */
final class MakeAdminCommand extends Command
{
    protected $signature = 'store:make-admin {email} {--name=Store admin}';

    protected $description = 'Make an account a store admin, creating it if needed';

    public function handle(): int
    {
        $email = mb_strtolower((string) $this->argument('email'));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('That is not an email address.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();
        $password = null;

        if (! $user instanceof User) {
            $password = Str::password(20);
            $user = User::query()->create([
                'name' => (string) $this->option('name'),
                'email' => $email,
                'password' => $password,
            ]);
        }

        $user->forceFill(['role' => UserRole::Admin])->save();

        $this->info("{$email} is now a store admin.");

        if ($password !== null) {
            $this->line("Temporary password: {$password}");
            $this->line('Sign in, change it, and turn on two-factor sign-in under Security.');
        }

        return self::SUCCESS;
    }
}
