<?php

namespace App\Console\Commands;

use App\Services\UserManagementService;
use Illuminate\Console\Command;

class UserResetPasswordCommand extends Command
{
    protected $signature = 'user:reset-password {email} {--password=}';

    protected $description = 'Reset a ServiceLog user password';

    public function handle(UserManagementService $users): int
    {
        $email = (string) $this->argument('email');
        $user = $users->findByEmail($email);
        if (! $user) {
            $this->error("User [{$email}] not found.");

            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('New password');
        if (! is_string($password) || strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $users->resetPassword($user, $password);
        $this->info("Password updated for {$user->email}.");

        return self::SUCCESS;
    }
}
