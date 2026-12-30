<?php

namespace App\Console\Commands;

use App\Services\UserManagementService;
use Illuminate\Console\Command;

class UserAdminCommand extends Command
{
    protected $signature = 'user:admin {email} {--revoke}';

    protected $description = 'Grant or revoke administrator privileges for a user';

    public function handle(UserManagementService $users): int
    {
        $email = (string) $this->argument('email');
        $user = $users->findByEmail($email);
        if (! $user) {
            $this->error("User [{$email}] not found.");

            return self::FAILURE;
        }

        $grant = ! (bool) $this->option('revoke');
        $users->setAdmin($user, $grant);
        $this->info(($grant ? 'Granted' : 'Revoked')." administrator privileges for {$user->email}.");

        return self::SUCCESS;
    }
}
