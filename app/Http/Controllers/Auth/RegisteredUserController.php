<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\LoginAttemptService;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $users,
        private readonly LoginAttemptService $loginAttempts,
    ) {}

    public function create(): Response|RedirectResponse
    {
        if (! $this->users->isRegistrationOpen()) {
            return redirect()->route('login')
                ->with('status', 'Registration is invite-only. Ask an administrator to create your account.');
        }

        return Inertia::render('Auth/Register');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $this->users->isRegistrationOpen()) {
            abort(403, 'Registration is invite-only.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $this->users->createUser(
            name: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
        );

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $this->loginAttempts->record(
            request: $request,
            email: $user->email,
            status: 'success',
            authMethod: 'password',
            user: $user,
        );

        return redirect()->route('dashboard')
            ->with('success', 'Welcome to ServiceLog! Your administrator account is ready.');
    }
}
