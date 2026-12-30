<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExternalIntegration;
use App\Services\PlateLookup\CarJamMcpClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AdminIntegrationController extends Controller
{
    public function __construct(
        private readonly CarJamMcpClient $carJamMcp,
    ) {}

    public function index(Request $request): Response
    {
        $integration = ExternalIntegration::carJamMcp();
        $activeMode = $this->carJamMcp->resolveActiveAuthMode();

        return Inertia::render('Admin/Integrations', [
            'carjam' => [
                'mcp_url' => $integration->mcp_url ?: CarJamMcpClient::DEFAULT_MCP_URL,
                'auth_mode' => $integration->auth_mode,
                'active_auth_mode' => $activeMode,
                'is_connected' => $activeMode !== 'none',
                'has_api_key' => filled($integration->api_key),
                'has_access_token' => filled($integration->access_token),
                'has_refresh_token' => filled($integration->refresh_token),
                'env_api_key_set' => filled(config('services.plate_lookup.mcp_api_key')),
                'env_token_set' => filled(config('services.plate_lookup.mcp_access_token')),
                'token_expires_at' => $integration->token_expires_at?->toIso8601String(),
                'connected_at' => $integration->connected_at?->toIso8601String(),
                'last_tested_at' => $integration->last_tested_at?->toIso8601String(),
                'last_error' => $integration->last_error,
                'discovered_tools' => (array) data_get($integration->settings_json, 'discovered_tools', []),
                'scraper_fallback_enabled' => $this->carJamMcp->isScraperFallbackEnabled(),
                'oauth_redirect_uri' => route('admin.integrations.carjam.callback'),
            ],
        ]);
    }

    public function startOAuth(Request $request): SymfonyResponse
    {
        $redirectUri = route('admin.integrations.carjam.callback');

        try {
            $flow = $this->carJamMcp->beginOAuth($redirectUri);
        } catch (\Throwable $e) {
            return redirect()->route('admin.integrations.index')
                ->with('error', 'Could not start CarJam OAuth sign-in: '.$e->getMessage());
        }

        $request->session()->put('carjam_mcp_oauth', [
            'state' => $flow['state'],
            'code_verifier' => $flow['code_verifier'],
            'redirect_uri' => $flow['redirect_uri'],
        ]);

        return Inertia::location($flow['authorize_url']);
    }

    public function oauthCallback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            $desc = $request->string('error_description', $request->string('error')->toString())->toString();

            return redirect()->route('admin.integrations.index')
                ->with('error', "CarJam sign-in was cancelled or denied: {$desc}");
        }

        $sessionFlow = $request->session()->pull('carjam_mcp_oauth');
        $state = $request->string('state')->toString();
        $code = $request->string('code')->toString();

        if (! is_array($sessionFlow) || $state === '' || $code === '' || ! hash_equals((string) ($sessionFlow['state'] ?? ''), $state)) {
            return redirect()->route('admin.integrations.index')
                ->with('error', 'Invalid or expired CarJam OAuth session state. Please try connecting again.');
        }

        try {
            $this->carJamMcp->completeOAuth(
                code: $code,
                codeVerifier: (string) $sessionFlow['code_verifier'],
                redirectUri: (string) $sessionFlow['redirect_uri'],
                userId: $request->user()?->id,
            );

            $test = $this->carJamMcp->testConnection();

            return redirect()->route('admin.integrations.index')
                ->with('success', $test['ok']
                    ? 'CarJam MCP connected via OAuth! '.$test['message']
                    : 'CarJam OAuth connected, but the connection check returned: '.$test['message']);
        } catch (\Throwable $e) {
            return redirect()->route('admin.integrations.index')
                ->with('error', $e->getMessage());
        }
    }

    public function saveCredentials(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mcp_url' => ['required', 'url', 'max:255'],
            'credential_type' => ['required', 'string', Rule::in(['keep', 'api_key', 'bearer_token'])],
            'secret_value' => ['nullable', 'string', 'max:4096'],
            'scraper_fallback_enabled' => ['sometimes', 'boolean'],
        ]);

        $integration = ExternalIntegration::carJamMcp();
        $settings = is_array($integration->settings_json) ? $integration->settings_json : [];
        $settings['scraper_fallback_enabled'] = (bool) ($validated['scraper_fallback_enabled'] ?? true);

        $updates = [
            'mcp_url' => trim($validated['mcp_url']),
            'settings_json' => $settings,
        ];

        $secret = trim((string) ($validated['secret_value'] ?? ''));

        if ($validated['credential_type'] === 'api_key') {
            if ($secret === '' && ! filled($integration->api_key)) {
                return back()->withErrors(['secret_value' => 'Please enter a CarJam Developer API Key.']);
            }
            $updates['auth_mode'] = 'api_key';
            if ($secret !== '') {
                $updates['api_key'] = $secret;
            }
            $updates['connected_by'] = $request->user()?->id;
            $updates['connected_at'] = now();
            $updates['last_error'] = null;
        } elseif ($validated['credential_type'] === 'bearer_token') {
            if ($secret === '' && ! filled($integration->access_token)) {
                return back()->withErrors(['secret_value' => 'Please enter a CarJam MCP Bearer token.']);
            }
            $updates['auth_mode'] = 'bearer_token';
            if ($secret !== '') {
                $updates['access_token'] = $secret;
                $updates['refresh_token'] = null;
                $updates['token_expires_at'] = null;
            }
            $updates['connected_by'] = $request->user()?->id;
            $updates['connected_at'] = now();
            $updates['last_error'] = null;
        }

        $integration->update($updates);

        return back()->with('success', 'CarJam MCP settings saved.');
    }

    public function test(): RedirectResponse
    {
        $result = $this->carJamMcp->testConnection();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function disconnect(): RedirectResponse
    {
        $integration = ExternalIntegration::carJamMcp();
        $this->carJamMcp->disconnect($integration);

        return back()->with('success', 'Disconnected CarJam MCP credentials.');
    }
}
