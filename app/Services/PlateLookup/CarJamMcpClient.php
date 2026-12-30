<?php

namespace App\Services\PlateLookup;

use App\Models\ExternalIntegration;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CarJamMcpClient
{
    public const DEFAULT_MCP_URL = 'https://www.carjam.co.nz/mcp/';

    /**
     * Check whether CarJam MCP has usable credentials from Admin DB or .env.
     */
    public function isConfigured(): bool
    {
        return $this->resolveActiveAuthMode() !== 'none';
    }

    /**
     * @return 'oauth'|'api_key'|'bearer_token'|'env_api_key'|'env_bearer_token'|'none'
     */
    public function resolveActiveAuthMode(): string
    {
        $integration = $this->getIntegrationSafe();

        if ($integration) {
            if ($integration->auth_mode === 'oauth' && (filled($integration->access_token) || filled($integration->refresh_token))) {
                return 'oauth';
            }
            if ($integration->auth_mode === 'api_key' && filled($integration->api_key)) {
                return 'api_key';
            }
            if ($integration->auth_mode === 'bearer_token' && filled($integration->access_token)) {
                return 'bearer_token';
            }
        }

        if (filled(config('services.plate_lookup.mcp_api_key'))) {
            return 'env_api_key';
        }
        if (filled(config('services.plate_lookup.mcp_access_token'))) {
            return 'env_bearer_token';
        }

        return 'none';
    }

    public function isScraperFallbackEnabled(): bool
    {
        $integration = $this->getIntegrationSafe();
        if ($integration && is_array($integration->settings_json) && array_key_exists('scraper_fallback_enabled', $integration->settings_json)) {
            return (bool) $integration->settings_json['scraper_fallback_enabled'];
        }

        return (bool) config('services.plate_lookup.auto_fetch', true);
    }

    public function getMcpUrl(): string
    {
        $integration = $this->getIntegrationSafe();
        $url = trim((string) ($integration?->mcp_url ?: config('services.plate_lookup.mcp_url', self::DEFAULT_MCP_URL)));

        return $url !== '' ? $url : self::DEFAULT_MCP_URL;
    }

    /**
     * Discover RFC 9728 protected-resource & RFC 8414 authorization-server metadata.
     *
     * @return array<string, mixed>
     */
    public function discoverOAuthMetadata(?string $mcpUrl = null): array
    {
        $url = $mcpUrl ?: $this->getMcpUrl();
        $parsed = parse_url($url);
        $origin = ($parsed['scheme'] ?? 'https').'://'.($parsed['host'] ?? 'www.carjam.co.nz')
            .(isset($parsed['port']) ? ':'.$parsed['port'] : '');
        $path = trim((string) ($parsed['path'] ?? '/mcp/'), '/');

        return Cache::remember("carjam_mcp_oauth_meta:{$url}", 3600, function () use ($origin, $path, $url): array {
            $resourceMeta = [];
            $resourceResp = Http::timeout(10)->acceptJson()->get("{$origin}/.well-known/oauth-protected-resource/{$path}/");
            if ($resourceResp->successful() && is_array($resourceResp->json())) {
                $resourceMeta = $resourceResp->json();
            }

            $authServer = rtrim((string) ($resourceMeta['authorization_servers'][0] ?? $origin), '/');
            $authResp = Http::timeout(10)->acceptJson()->get("{$authServer}/.well-known/oauth-authorization-server");
            if (! $authResp->successful() || ! is_array($authResp->json())) {
                throw new \RuntimeException('Unable to discover CarJam OAuth authorization server metadata.');
            }

            $authMeta = $authResp->json();

            return [
                'resource' => (string) ($resourceMeta['resource'] ?? $url),
                'scopes' => is_array($resourceMeta['scopes_supported'] ?? null)
                    ? implode(' ', $resourceMeta['scopes_supported'])
                    : 'mcp',
                'authorization_endpoint' => (string) ($authMeta['authorization_endpoint'] ?? "{$authServer}/oauth/authorize/"),
                'token_endpoint' => (string) ($authMeta['token_endpoint'] ?? "{$authServer}/oauth/token/"),
                'registration_endpoint' => (string) ($authMeta['registration_endpoint'] ?? "{$authServer}/oauth/register/"),
                'revocation_endpoint' => (string) ($authMeta['revocation_endpoint'] ?? ''),
            ];
        });
    }

    /**
     * Begin OAuth 2.1 + PKCE S256 flow (auto-registering dynamic client if needed).
     *
     * @return array{authorize_url:string,state:string,code_verifier:string,redirect_uri:string}
     */
    public function beginOAuth(string $redirectUri): array
    {
        $integration = ExternalIntegration::carJamMcp();
        $meta = $this->discoverOAuthMetadata($integration->mcp_url);

        $registeredRedirect = data_get($integration->settings_json, 'registered_redirect_uri');
        if (! filled($integration->client_id) || $registeredRedirect !== $redirectUri) {
            $regResp = Http::timeout(10)
                ->acceptJson()
                ->asJson()
                ->post($meta['registration_endpoint'], [
                    'client_name' => config('app.name', 'ServiceLog'),
                    'redirect_uris' => [$redirectUri],
                    'grant_types' => ['authorization_code', 'refresh_token'],
                    'response_types' => ['code'],
                    'token_endpoint_auth_method' => 'none',
                    'scope' => $meta['scopes'],
                ]);

            if (! $regResp->successful() || ! filled($regResp->json('client_id'))) {
                throw new \RuntimeException('CarJam OAuth dynamic client registration failed: HTTP '.$regResp->status());
            }

            $settings = is_array($integration->settings_json) ? $integration->settings_json : [];
            $settings['registered_redirect_uri'] = $redirectUri;

            $integration->update([
                'client_id' => (string) $regResp->json('client_id'),
                'client_secret' => $regResp->json('client_secret') ? (string) $regResp->json('client_secret') : null,
                'settings_json' => $settings,
            ]);
        }

        $codeVerifier = $this->base64UrlEncode(random_bytes(48));
        $codeChallenge = $this->base64UrlEncode(hash('sha256', $codeVerifier, true));
        $state = Str::random(40);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $integration->client_id,
            'redirect_uri' => $redirectUri,
            'scope' => $meta['scopes'],
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'resource' => $meta['resource'],
        ]);

        return [
            'authorize_url' => $meta['authorization_endpoint'].'?'.$query,
            'state' => $state,
            'code_verifier' => $codeVerifier,
            'redirect_uri' => $redirectUri,
        ];
    }

    /**
     * Exchange authorization code for OAuth tokens and store encrypted in SQLite.
     */
    public function completeOAuth(string $code, string $codeVerifier, string $redirectUri, ?int $userId = null): ExternalIntegration
    {
        $integration = ExternalIntegration::carJamMcp();
        $meta = $this->discoverOAuthMetadata($integration->mcp_url);

        $payload = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => $integration->client_id,
            'code_verifier' => $codeVerifier,
            'resource' => $meta['resource'],
        ];
        if (filled($integration->client_secret)) {
            $payload['client_secret'] = $integration->client_secret;
        }

        $resp = Http::timeout(12)->asForm()->acceptJson()->post($meta['token_endpoint'], $payload);
        if (! $resp->successful() || ! filled($resp->json('access_token'))) {
            $detail = (string) ($resp->json('error_description') ?: $resp->json('error') ?: 'HTTP '.$resp->status());
            $integration->update(['last_error' => "OAuth token exchange failed: {$detail}"]);
            throw new \RuntimeException("CarJam OAuth token exchange failed: {$detail}");
        }

        $expiresIn = (int) ($resp->json('expires_in') ?? 3600);
        $integration->update([
            'auth_mode' => 'oauth',
            'access_token' => (string) $resp->json('access_token'),
            'refresh_token' => $resp->json('refresh_token') ? (string) $resp->json('refresh_token') : $integration->refresh_token,
            'token_expires_at' => now()->addSeconds(max(60, $expiresIn)),
            'connected_by' => $userId,
            'connected_at' => now(),
            'last_error' => null,
        ]);

        return $integration->fresh();
    }

    /**
     * Refresh the persisted OAuth access token using the stored refresh token.
     */
    public function refreshOAuthToken(ExternalIntegration $integration): bool
    {
        if (! filled($integration->refresh_token) || ! filled($integration->client_id)) {
            return false;
        }

        try {
            $meta = $this->discoverOAuthMetadata($integration->mcp_url);
            $payload = [
                'grant_type' => 'refresh_token',
                'refresh_token' => $integration->refresh_token,
                'client_id' => $integration->client_id,
                'resource' => $meta['resource'],
            ];
            if (filled($integration->client_secret)) {
                $payload['client_secret'] = $integration->client_secret;
            }

            $resp = Http::timeout(12)->asForm()->acceptJson()->post($meta['token_endpoint'], $payload);
            if (! $resp->successful() || ! filled($resp->json('access_token'))) {
                $integration->update(['last_error' => 'CarJam OAuth refresh failed: HTTP '.$resp->status()]);

                return false;
            }

            $expiresIn = (int) ($resp->json('expires_in') ?? 3600);
            $integration->update([
                'access_token' => (string) $resp->json('access_token'),
                'refresh_token' => $resp->json('refresh_token') ? (string) $resp->json('refresh_token') : $integration->refresh_token,
                'token_expires_at' => now()->addSeconds(max(60, $expiresIn)),
                'last_error' => null,
            ]);

            return true;
        } catch (\Throwable $e) {
            $integration->update(['last_error' => 'CarJam OAuth refresh error: '.$e->getMessage()]);

            return false;
        }
    }

    public function disconnect(ExternalIntegration $integration): void
    {
        if ($integration->auth_mode === 'oauth' && filled($integration->refresh_token ?: $integration->access_token)) {
            try {
                $meta = $this->discoverOAuthMetadata($integration->mcp_url);
                if (! empty($meta['revocation_endpoint'])) {
                    Http::timeout(6)->asForm()->post($meta['revocation_endpoint'], [
                        'token' => $integration->refresh_token ?: $integration->access_token,
                        'client_id' => $integration->client_id,
                    ]);
                }
            } catch (\Throwable) {
                // Best-effort revocation
            }
        }

        $settings = is_array($integration->settings_json) ? $integration->settings_json : [];
        unset($settings['discovered_tools']);

        $integration->update([
            'auth_mode' => 'none',
            'api_key' => null,
            'access_token' => null,
            'refresh_token' => null,
            'token_expires_at' => null,
            'connected_at' => null,
            'last_error' => null,
            'settings_json' => $settings,
        ]);
    }

    /**
     * Test the MCP connection by running initialize + tools/list.
     *
     * @return array{ok:bool,auth_mode:string,tools:list<string>,message:string}
     */
    public function testConnection(): array
    {
        $authMode = $this->resolveActiveAuthMode();
        if ($authMode === 'none') {
            return [
                'ok' => false,
                'auth_mode' => 'none',
                'tools' => [],
                'message' => 'CarJam MCP is not connected yet. Connect your free CarJam account via OAuth or enter an API key.',
            ];
        }

        $integration = ExternalIntegration::carJamMcp();

        try {
            $session = $this->openSession();
            $toolsResult = $this->rpcCall('tools/list', new \stdClass, $session['session_id']);
            $tools = [];
            foreach ((array) ($toolsResult['tools'] ?? []) as $tool) {
                if (is_array($tool) && ! empty($tool['name'])) {
                    $tools[] = (string) $tool['name'];
                }
            }

            $settings = is_array($integration->settings_json) ? $integration->settings_json : [];
            $settings['discovered_tools'] = $tools;

            $integration->update([
                'settings_json' => $settings,
                'last_tested_at' => now(),
                'last_error' => null,
            ]);

            return [
                'ok' => true,
                'auth_mode' => $authMode,
                'tools' => $tools,
                'message' => 'Connected to CarJam MCP ('.count($tools).' tool'.(count($tools) === 1 ? '' : 's').' available).',
            ];
        } catch (\Throwable $e) {
            $integration->update([
                'last_tested_at' => now(),
                'last_error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'auth_mode' => $authMode,
                'tools' => [],
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Query CarJam MCP for a New Zealand registration plate.
     * Returns raw structured array + text blocks from the MCP tool result, or null if not configured / failed.
     *
     * @return array{structured:?array<string,mixed>,text:string,tool_name:string}|null
     */
    public function lookupPlateRaw(string $plate): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $integration = $this->getIntegrationSafe();

        try {
            $session = $this->openSession();
            $toolsResult = $this->rpcCall('tools/list', new \stdClass, $session['session_id']);
            $tools = (array) ($toolsResult['tools'] ?? []);

            $chosen = $this->selectVehicleLookupTool($tools);
            $toolName = (string) ($chosen['name'] ?? 'CarJam_vehicle_lookup');
            $argKey = $this->resolvePlateArgumentKey($chosen);

            $callResult = $this->rpcCall('tools/call', [
                'name' => $toolName,
                'arguments' => [$argKey => $plate],
            ], $session['session_id']);

            if ((bool) ($callResult['isError'] ?? false)) {
                $errText = $this->extractTextFromToolResult($callResult);
                $integration?->update(['last_error' => $errText ?: 'CarJam MCP tool returned an error.']);

                return null;
            }

            $structured = is_array($callResult['structuredContent'] ?? null) ? $callResult['structuredContent'] : null;
            $text = $this->extractTextFromToolResult($callResult);

            if ($structured === null && $text !== '') {
                $decoded = json_decode(trim($text), true);
                if (is_array($decoded)) {
                    $structured = $decoded;
                }
            }

            if ($structured === null && trim($text) === '') {
                return null;
            }

            $integration?->update(['last_error' => null]);

            return [
                'structured' => $structured,
                'text' => $text,
                'tool_name' => $toolName,
            ];
        } catch (\Throwable $e) {
            $integration?->update(['last_error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * @return array{session_id:?string,server_info:array<string,mixed>}
     */
    private function openSession(): array
    {
        $response = $this->sendRawRpc([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-03-26',
                'capabilities' => new \stdClass,
                'clientInfo' => [
                    'name' => 'ServiceLog',
                    'version' => (string) config('app.version', '0.2.0'),
                ],
            ],
        ]);

        $sessionId = $response->header('Mcp-Session-Id') ?: $response->header('mcp-session-id') ?: null;
        $data = $this->parseRpcResponse($response);

        // Best-effort MCP initialized notification
        try {
            $this->sendRawRpc([
                'jsonrpc' => '2.0',
                'method' => 'notifications/initialized',
            ], $sessionId, allowEmptyResponse: true);
        } catch (\Throwable) {
            // Non-fatal per Streamable HTTP spec
        }

        return [
            'session_id' => $sessionId,
            'server_info' => is_array($data['serverInfo'] ?? null) ? $data['serverInfo'] : [],
        ];
    }

    /**
     * @param  array<string, mixed>|object  $params
     * @return array<string, mixed>
     */
    private function rpcCall(string $method, array|object $params, ?string $sessionId = null): array
    {
        $response = $this->sendRawRpc([
            'jsonrpc' => '2.0',
            'id' => random_int(2, 999999),
            'method' => $method,
            'params' => $params,
        ], $sessionId);

        return $this->parseRpcResponse($response);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function sendRawRpc(array $payload, ?string $sessionId = null, bool $allowEmptyResponse = false): Response
    {
        $integration = $this->getIntegrationSafe();

        // Proactively refresh OAuth access token if expiring soon
        if (
            $integration
            && $integration->auth_mode === 'oauth'
            && filled($integration->refresh_token)
            && ($integration->token_expires_at === null || $integration->token_expires_at->isBefore(now()->addMinutes(2)))
        ) {
            $this->refreshOAuthToken($integration);
            $integration->refresh();
        }

        $headers = $this->buildRequestHeaders($integration, $sessionId);
        $url = $this->getMcpUrl();

        $response = Http::timeout(15)
            ->withHeaders($headers)
            ->asJson()
            ->post($url, $payload);

        // Retry once on 401 if OAuth refresh token is available
        if (
            $response->status() === 401
            && $integration
            && $integration->auth_mode === 'oauth'
            && filled($integration->refresh_token)
            && $this->refreshOAuthToken($integration)
        ) {
            $integration->refresh();
            $headers = $this->buildRequestHeaders($integration, $sessionId);
            $response = Http::timeout(15)
                ->withHeaders($headers)
                ->asJson()
                ->post($url, $payload);
        }

        if ($allowEmptyResponse && in_array($response->status(), [200, 202, 204], true)) {
            return $response;
        }

        if (! $response->successful()) {
            throw new \RuntimeException('CarJam MCP HTTP '.$response->status().($response->status() === 401 ? ' (Unauthorized — reconnect CarJam in Admin -> Integrations)' : ''));
        }

        return $response;
    }

    /**
     * @return array<string, string>
     */
    private function buildRequestHeaders(?ExternalIntegration $integration, ?string $sessionId): array
    {
        $headers = [
            'Accept' => 'application/json, text/event-stream',
            'User-Agent' => 'ServiceLog/'.config('app.version', '0.2.0'),
        ];

        if ($sessionId) {
            $headers['Mcp-Session-Id'] = $sessionId;
        }

        $mode = $this->resolveActiveAuthMode();
        if ($mode === 'oauth' && $integration && filled($integration->access_token)) {
            $headers['Authorization'] = 'Bearer '.$integration->access_token;
        } elseif ($mode === 'api_key' && $integration && filled($integration->api_key)) {
            $headers['API-KEY'] = (string) $integration->api_key;
        } elseif ($mode === 'bearer_token' && $integration && filled($integration->access_token)) {
            $headers['Authorization'] = 'Bearer '.$integration->access_token;
        } elseif ($mode === 'env_api_key') {
            $headers['API-KEY'] = (string) config('services.plate_lookup.mcp_api_key');
        } elseif ($mode === 'env_bearer_token') {
            $headers['Authorization'] = 'Bearer '.config('services.plate_lookup.mcp_access_token');
        }

        return $headers;
    }

    /**
     * Parse either standard JSON-RPC 2.0 JSON or Streamable HTTP text/event-stream (SSE).
     *
     * @return array<string, mixed>
     */
    private function parseRpcResponse(Response $response): array
    {
        $contentType = strtolower((string) $response->header('Content-Type'));
        $body = trim($response->body());
        $decoded = null;

        if (str_contains($contentType, 'text/event-stream') || str_starts_with($body, 'event:') || str_starts_with($body, 'data:')) {
            $lines = preg_split('/\r\n|\r|\n/', $body) ?: [];
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if (! str_starts_with($trimmed, 'data:')) {
                    continue;
                }
                $jsonChunk = trim(substr($trimmed, 5));
                if ($jsonChunk === '' || $jsonChunk === '[DONE]') {
                    continue;
                }
                $candidate = json_decode($jsonChunk, true);
                if (is_array($candidate) && (isset($candidate['result']) || isset($candidate['error']))) {
                    $decoded = $candidate;
                }
            }
        } else {
            $decoded = $response->json();
        }

        if (! is_array($decoded)) {
            throw new \RuntimeException('CarJam MCP returned an unexpected non-JSON response.');
        }

        if (isset($decoded['error'])) {
            $msg = is_array($decoded['error']) ? (string) ($decoded['error']['message'] ?? 'Unknown MCP error') : (string) $decoded['error'];
            throw new \RuntimeException("CarJam MCP error: {$msg}");
        }

        return is_array($decoded['result'] ?? null) ? $decoded['result'] : [];
    }

    /**
     * @param  list<mixed>  $tools
     * @return array<string, mixed>
     */
    private function selectVehicleLookupTool(array $tools): array
    {
        foreach ($tools as $tool) {
            if (is_array($tool) && strcasecmp((string) ($tool['name'] ?? ''), 'CarJam_vehicle_lookup') === 0) {
                return $tool;
            }
        }

        foreach ($tools as $tool) {
            if (! is_array($tool)) {
                continue;
            }
            $name = strtolower((string) ($tool['name'] ?? ''));
            if (str_contains($name, 'lookup') || str_contains($name, 'vehicle')) {
                return $tool;
            }
        }

        return ['name' => 'CarJam_vehicle_lookup'];
    }

    /**
     * @param  array<string, mixed>  $tool
     */
    private function resolvePlateArgumentKey(array $tool): string
    {
        $props = data_get($tool, 'inputSchema.properties', []);
        if (is_array($props)) {
            foreach (['plate', 'plate_or_vin', 'registration', 'registration_plate', 'query', 'identifier'] as $candidate) {
                if (array_key_exists($candidate, $props)) {
                    return $candidate;
                }
            }
            $firstKey = array_key_first($props);
            if (is_string($firstKey) && $firstKey !== '') {
                return $firstKey;
            }
        }

        return 'plate';
    }

    /**
     * @param  array<string, mixed>  $callResult
     */
    private function extractTextFromToolResult(array $callResult): string
    {
        $chunks = [];
        foreach ((array) ($callResult['content'] ?? []) as $item) {
            if (is_array($item) && ($item['type'] ?? null) === 'text' && is_string($item['text'] ?? null)) {
                $chunks[] = $item['text'];
            }
        }

        return trim(implode("\n", $chunks));
    }

    private function getIntegrationSafe(): ?ExternalIntegration
    {
        try {
            if (! Schema::hasTable('external_integrations')) {
                return null;
            }

            return ExternalIntegration::query()->where('provider', 'carjam_mcp')->first();
        } catch (\Throwable) {
            return null;
        }
    }

    private function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }
}
