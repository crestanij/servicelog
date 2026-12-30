<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AdminUserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $users,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Users', [
            'users' => User::query()
                ->orderByDesc('is_admin')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'is_admin', 'created_at']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', Password::defaults()],
            'is_admin' => ['sometimes', 'boolean'],
        ]);

        if ($this->users->findByEmail($validated['email'])) {
            return back()->withErrors(['email' => 'A user with that email already exists.']);
        }

        $this->users->createUser(
            name: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
            isAdmin: (bool) ($validated['is_admin'] ?? false),
        );

        return back()->with('success', 'User account created.');
    }

    public function toggleAdmin(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id && $user->is_admin) {
            return back()->with('error', 'You cannot remove your own administrator role.');
        }

        $this->users->setAdmin($user, ! $user->is_admin);

        return back()->with('success', "Updated administrator status for {$user->email}.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', Password::defaults()],
        ]);

        $this->users->resetPassword($user, $validated['password']);

        return back()->with('success', "Password reset for {$user->email}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return back()->with('success', "Deleted user {$user->email}.");
    }
}
