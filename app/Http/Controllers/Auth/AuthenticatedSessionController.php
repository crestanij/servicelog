<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\LoginAttemptService;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly UserManagementService $users,
        private readonly LoginAttemptService $loginAttempts,
    ) {}

    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'registrationOpen' => $this->users->isRegistrationOpen(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $email = $this->users->normalizeEmail($validated['email']);
        $ip = $this->loginAttempts->resolveClientIp($request);
        $throttleKey = Str::transliterate("{$email}|{$ip}");

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->loginAttempts->record(
                request: $request,
                email: $email,
                status: 'throttled',
                authMethod: 'password',
                failureReason: "rate_limited_{$seconds}s",
            );

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $user = $this->users->findByEmail($email);

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            $this->loginAttempts->record(
                request: $request,
                email: $email,
                status: 'failed',
                authMethod: 'password',
                failureReason: 'invalid_credentials',
                user: $user,
            );

            throw ValidationException::withMessages([
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, (bool) ($validated['remember'] ?? true));
        $request->session()->regenerate();

        $this->loginAttempts->record(
            request: $request,
            email: $email,
            status: 'success',
            authMethod: 'password',
            user: $user,
        );

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
