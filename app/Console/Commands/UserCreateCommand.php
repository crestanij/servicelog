<?php

namespace App\Console\Commands;

use App\Services\UserManagementService;
use Illuminate\Console\Command;

class UserCreateCommand extends Command
{
    protected $signature = 'user:create {email?} {--name=} {--password=} {--admin}';

    protected $description = 'Create a ServiceLog user account';

    public function handle(UserManagementService $users): int
    {
        $email = $this->argument('email') ?: $this->ask('Email address');
        if (! is_string($email) || trim($email) === '') {
            $this->error('Email is required.');

            return self::FAILURE;
        }

        if ($users->findByEmail($email)) {
            $this->error("User [{$email}] already exists.");

            return self::FAILURE;
        }

        $name = $this->option('name') ?: $this->ask('Full name', strstr($email, '@', true) ?: 'User');
        $password = $this->option('password') ?: $this->secret('Password');
        if (! is_string($password) || strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $user = $users->createUser(
            name: (string) $name,
            email: $email,
            password: $password,
            isAdmin: (bool) $this->option('admin'),
        );

        $this->info("Created user #{$user->id} ({$user->email}) [admin=".($user->is_admin ? 'yes' : 'no').'].');

        return self::SUCCESS;
    }
}
