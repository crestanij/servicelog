<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserManagementService
{
    public function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function isRegistrationOpen(): bool
    {
        return ! User::query()->exists();
    }

    public function findByEmail(string $email): ?User
    {
        $normalized = $this->normalizeEmail($email);

        return User::query()
            ->whereRaw('LOWER(email) = ?', [$normalized])
            ->first();
    }

    public function createUser(
        string $name,
        string $email,
        ?string $password = null,
        ?bool $isAdmin = null,
    ): User {
        $isFirstUser = ! User::query()->exists();
        $normalizedEmail = $this->normalizeEmail($email);

        return User::query()->create([
            'name' => trim($name) !== '' ? trim($name) : Str::before($normalizedEmail, '@'),
            'email' => $normalizedEmail,
            'password' => Hash::make($password ?? Str::random(32)),
            'is_admin' => $isFirstUser ? true : (bool) ($isAdmin ?? false),
        ]);
    }

    public function resetPassword(User $user, string $newPassword): User
    {
        $user->forceFill([
            'password' => Hash::make($newPassword),
            'remember_token' => Str::random(60),
        ])->save();

        return $user;
    }

    public function setAdmin(User $user, bool $isAdmin): User
    {
        $user->forceFill(['is_admin' => $isAdmin])->save();

        return $user;
    }
}
