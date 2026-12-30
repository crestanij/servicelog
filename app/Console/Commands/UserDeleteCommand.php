<?php

namespace App\Console\Commands;

use App\Services\UserManagementService;
use Illuminate\Console\Command;

class UserDeleteCommand extends Command
{
    protected $signature = 'user:delete {email} {--force}';

    protected $description = 'Delete a ServiceLog user account';

    public function handle(UserManagementService $users): int
    {
        $email = (string) $this->argument('email');
        $user = $users->findByEmail($email);
        if (! $user) {
            $this->error("User [{$email}] not found.");

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Delete user {$user->email}?")) {
            $this->info('Cancelled.');

            return self::SUCCESS;
        }

        $user->delete();
        $this->info("Deleted user {$email}.");

        return self::SUCCESS;
    }
}
