<?php

namespace Tests\Feature;

use App\Models\ExternalIntegration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlateLookupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_deterministic_carjam_pasted_text_parser_extracts_specs_and_flags_rollback_anomaly(): void
    {
        $user = User::factory()->create();

        $carjamText = <<<'TEXT'
Plate: NZH410
Make: TOYOTA
Model: HILUX
Submodel: SR5 4WD Double Cab
Year of Manufacture: 2019
Main Colour: GRAPHITE
VIN: mr0ha3cd000412891
Fuel Type: Diesel
CC rating: 2,755 cc
Transmission: Automatic
WOF Expiry: 14/09/2026
Licence Expiry: 30/11/2026
First Registered in NZ: 14/06/2019

Odometer History
15/06/2022   62,400 km   WOF Inspection
18/06/2023   84,150 km   WOF Inspection
20/06/2024   71,200 km   WOF Inspection
19/06/2025   104,800 km  WOF Inspection
TEXT;

        $response = $this->actingAs($user)->postJson('/plate-lookup/parse-text', [
            'text' => $carjamText,
            'plate' => 'nzh410',
        ]);

        $response->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('source', 'carjam_paste_parser')
            ->assertJsonPath('plate', 'NZH410')
            ->assertJsonPath('vehicle.make', 'Toyota')
            ->assertJsonPath('vehicle.model', 'Hilux')
            ->assertJsonPath('vehicle.year', 2019)
            ->assertJsonPath('vehicle.vin', 'MR0HA3CD000412891')
            ->assertJsonPath('vehicle.fuel_type', 'diesel')
            ->assertJsonPath('vehicle.engine_cc', 2755)
            ->assertJsonPath('vehicle.wof_expires_at', '2026-09-14')
            ->assertJsonPath('vehicle.rego_expires_at', '2026-11-30')
            ->assertJsonPath('vehicle.ruc_enabled', true);

        $history = $response->json('odometer_history');
        $this->assertCount(4, $history);

        $this->assertSame(62400, $history[0]['km']);
        $this->assertFalse($history[0]['anomaly']);
        $this->assertTrue($history[0]['selected']);

        $this->assertSame(84150, $history[1]['km']);
        $this->assertFalse($history[1]['anomaly']);

        $this->assertSame(71200, $history[2]['km']);
        $this->assertTrue($history[2]['anomaly']);
        $this->assertFalse($history[2]['selected']);

        $this->assertSame(104800, $history[3]['km']);
        $this->assertFalse($history[3]['anomaly']);
        $this->assertTrue($history[3]['selected']);
    }

    public function test_carjam_mcp_is_primary_and_parses_streamable_http_sse_response(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        ExternalIntegration::query()->create([
            'provider' => 'carjam_mcp',
            'auth_mode' => 'api_key',
            'mcp_url' => 'https://www.carjam.co.nz/mcp/',
            'api_key' => 'cj-mcp-secret-key',
            'connected_by' => $admin->id,
            'connected_at' => now(),
        ]);

        Http::fake([
            'https://www.carjam.co.nz/mcp/' => function (HttpClientRequest $request) {
                $this->assertSame('cj-mcp-secret-key', $request->header('API-KEY')[0] ?? null);
                $method = $request['method'] ?? '';

                if ($method === 'initialize') {
                    return Http::response([
                        'jsonrpc' => '2.0',
                        'id' => $request['id'],
                        'result' => ['serverInfo' => ['name' => 'CarJam MCP']],
                    ], 200, ['Mcp-Session-Id' => 'sess-123']);
                }

                if ($method === 'notifications/initialized') {
                    return Http::response('', 202);
                }

                if ($method === 'tools/list') {
                    return Http::response([
                        'jsonrpc' => '2.0',
                        'id' => $request['id'],
                        'result' => [
                            'tools' => [
                                [
                                    'name' => 'CarJam_vehicle_lookup',
                                    'inputSchema' => [
                                        'properties' => ['plate' => ['type' => 'string']],
                                    ],
                                ],
                            ],
                        ],
                    ], 200);
                }

                if ($method === 'tools/call') {
                    $this->assertSame('CarJam_vehicle_lookup', $request['params']['name'] ?? null);
                    $this->assertSame('MCP888', $request['params']['arguments']['plate'] ?? null);

                    $payload = [
                        'jsonrpc' => '2.0',
                        'id' => $request['id'],
                        'result' => [
                            'content' => [
                                [
                                    'type' => 'text',
                                    'text' => json_encode([
                                        'vehicle' => [
                                            'registration_plate' => 'MCP888',
                                            'make' => 'SUBARU',
                                            'model' => 'OUTBACK',
                                            'year_of_manufacture' => 2020,
                                            'fuel_type' => 'Petrol',
                                            'cc_rating' => 2498,
                                            'expiry_date_of_last_successful_wof' => '2027-02-10',
                                        ],
                                        'odometer_history' => [
                                            ['odometer_date' => '2024-02-01', 'odometer_reading' => 41200, 'source' => 'WOF'],
                                            ['odometer_date' => '2025-02-05', 'odometer_reading' => 56900, 'source' => 'WOF'],
                                        ],
                                    ]),
                                ],
                            ],
                        ],
                    ];

                    return Http::response(
                        "event: message\ndata: ".json_encode($payload)."\n\n",
                        200,
                        ['Content-Type' => 'text/event-stream'],
                    );
                }

                return Http::response([], 400);
            },
        ]);

        $response = $this->actingAs($admin)->postJson('/plate-lookup', [
            'plate' => 'mcp 888',
        ]);

        $response->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('source', 'carjam_mcp')
            ->assertJsonPath('plate', 'MCP888')
            ->assertJsonPath('vehicle.make', 'Subaru')
            ->assertJsonPath('vehicle.model', 'Outback')
            ->assertJsonPath('vehicle.year', 2020)
            ->assertJsonPath('vehicle.engine_cc', 2498)
            ->assertJsonPath('vehicle.wof_expires_at', '2027-02-10')
            ->assertJsonCount(2, 'odometer_history');
    }

    public function test_waterfall_falls_back_from_mcp_error_to_scraper_then_manual(): void
    {
        $user = User::factory()->create();

        ExternalIntegration::query()->create([
            'provider' => 'carjam_mcp',
            'auth_mode' => 'api_key',
            'mcp_url' => 'https://www.carjam.co.nz/mcp/',
            'api_key' => 'expired-key',
            'settings_json' => ['scraper_fallback_enabled' => true],
        ]);

        $challengeHtml = '<!DOCTYPE html><html><head><title>Just a moment...</title></head><body><div class="cf-turnstile"></div>'.str_repeat('<!-- pad -->', 80).'</body></html>';

        Http::fake([
            'https://www.carjam.co.nz/mcp/' => Http::response(['error' => 'unauthorized'], 401),
            'https://www.carjam.co.nz/car/*' => Http::response($challengeHtml, 200),
        ]);

        $response = $this->actingAs($user)->postJson('/plate-lookup', [
            'plate' => 'XYZ789',
        ]);

        $response->assertOk()
            ->assertJsonPath('found', false)
            ->assertJsonPath('source', 'manual_fallback')
            ->assertJsonPath('plate', 'XYZ789')
            ->assertJsonPath('links.carjam', 'https://www.carjam.co.nz/car/?plate=XYZ789');
    }

    public function test_admin_can_configure_carjam_mcp_via_oauth_and_non_admin_is_forbidden(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create(['is_admin' => false]);

        $this->actingAs($member)->get('/admin/integrations')->assertForbidden();
        $this->actingAs($admin)->get('/admin/integrations')->assertOk();

        Http::fake([
            'https://www.carjam.co.nz/.well-known/oauth-protected-resource/mcp/' => Http::response([
                'resource' => 'https://www.carjam.co.nz/mcp/',
                'authorization_servers' => ['https://www.carjam.co.nz'],
                'scopes_supported' => ['mcp'],
            ], 200),
            'https://www.carjam.co.nz/.well-known/oauth-authorization-server' => Http::response([
                'issuer' => 'https://www.carjam.co.nz',
                'authorization_endpoint' => 'https://www.carjam.co.nz/oauth/authorize/',
                'token_endpoint' => 'https://www.carjam.co.nz/oauth/token/',
                'registration_endpoint' => 'https://www.carjam.co.nz/oauth/register/',
                'revocation_endpoint' => 'https://www.carjam.co.nz/oauth/revoke/',
            ], 200),
            'https://www.carjam.co.nz/oauth/register/' => Http::response([
                'client_id' => 'dynamic-client-123',
            ], 201),
            'https://www.carjam.co.nz/oauth/token/' => Http::response([
                'access_token' => 'oauth-access-token-abc',
                'refresh_token' => 'oauth-refresh-token-xyz',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
            'https://www.carjam.co.nz/mcp/' => function (HttpClientRequest $request) {
                $method = $request['method'] ?? '';
                if ($method === 'initialize') {
                    return Http::response(['jsonrpc' => '2.0', 'id' => $request['id'], 'result' => []], 200);
                }
                if ($method === 'notifications/initialized') {
                    return Http::response('', 202);
                }

                return Http::response([
                    'jsonrpc' => '2.0',
                    'id' => $request['id'],
                    'result' => ['tools' => [['name' => 'CarJam_vehicle_lookup'], ['name' => 'CarJam_my_reports']]],
                ], 200);
            },
        ]);

        // Start OAuth flow
        $startResp = $this->actingAs($admin)->post('/admin/integrations/carjam/oauth/start');
        $startResp->assertRedirect();
        $location = (string) $startResp->headers->get('Location');
        $this->assertStringStartsWith('https://www.carjam.co.nz/oauth/authorize/', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('dynamic-client-123', $query['client_id'] ?? null);
        $this->assertSame('S256', $query['code_challenge_method'] ?? null);
        $this->assertNotEmpty($query['state'] ?? null);

        // Complete OAuth callback
        $callbackResp = $this->actingAs($admin)->get('/admin/integrations/carjam/oauth/callback?'.http_build_query([
            'code' => 'auth-code-999',
            'state' => $query['state'],
        ]));

        $callbackResp->assertRedirect('/admin/integrations');

        $integration = ExternalIntegration::carJamMcp()->fresh();
        $this->assertSame('oauth', $integration->auth_mode);
        $this->assertSame('oauth-access-token-abc', $integration->access_token);
        $this->assertSame('oauth-refresh-token-xyz', $integration->refresh_token);
        $this->assertSame(['CarJam_vehicle_lookup', 'CarJam_my_reports'], $integration->settings_json['discovered_tools'] ?? []);
    }

    public function test_official_carjam_api_driver_still_works_when_env_key_configured(): void
    {
        $user = User::factory()->create();

        config([
            'services.plate_lookup.carjam_api_key' => 'test-carjam-key',
            'services.plate_lookup.carjam_test_mode' => false,
        ]);

        Http::fake([
            'https://www.carjam.co.nz/api/car/*' => Http::response([
                'idh' => [
                    'vehicle' => [
                        'registration_plate' => 'ABC123',
                        'make' => 'TOYOTA',
                        'model' => 'COROLLA',
                        'submodel' => 'GX HYBRID',
                        'year_of_manufacture' => 2021,
                        'main_colour' => 'SILVER',
                        'vin' => 'JTDKB20U803123456',
                        'fuel_type' => 'Petrol Hybrid',
                        'cc_rating' => 1798,
                        'expiry_date_of_last_successful_wof' => '2026-10-15',
                        'licence_expiry_date' => '2026-08-01',
                    ],
                    'odometer_history' => [
                        ['odometer_date' => '2024-04-10', 'odometer_reading' => 34100, 'source' => 'WOF'],
                        ['odometer_date' => '2025-04-12', 'odometer_reading' => 48900, 'source' => 'WOF'],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/plate-lookup', [
            'plate' => 'abc 123',
        ]);

        $response->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('source', 'carjam_api')
            ->assertJsonPath('plate', 'ABC123')
            ->assertJsonPath('vehicle.make', 'Toyota')
            ->assertJsonPath('vehicle.model', 'Corolla')
            ->assertJsonPath('vehicle.fuel_type', 'hybrid')
            ->assertJsonPath('vehicle.ruc_enabled', false)
            ->assertJsonCount(2, 'odometer_history');
    }
}
