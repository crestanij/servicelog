<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class UserListCommand extends Command
{
    protected $signature = 'user:list';

    protected $description = 'List all ServiceLog user accounts';

    public function handle(): int
    {
        $rows = User::query()
            ->orderBy('id')
            ->get()
            ->map(fn (User $u) => [
                $u->id,
                $u->name,
                $u->email,
                $u->is_admin ? 'Yes' : 'No',
                $u->created_at?->toDateTimeString() ?? '—',
            ])
            ->all();

        if ($rows === []) {
            $this->info('No users found.');

            return self::SUCCESS;
        }

        $this->table(['ID', 'Name', 'Email', 'Admin', 'Created'], $rows);

        return self::SUCCESS;
    }
}
