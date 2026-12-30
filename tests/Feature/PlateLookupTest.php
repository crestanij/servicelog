<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        // Chronological order with 2024 rollback (71,200 < 84,150) flagged as anomaly & deselected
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

    public function test_official_carjam_api_driver_fetches_vehicle_and_odometer_history(): void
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

    public function test_public_fetch_cloudflare_challenge_falls_back_gracefully_to_guided_import(): void
    {
        $user = User::factory()->create();

        config([
            'services.plate_lookup.carjam_api_key' => '',
            'services.plate_lookup.auto_fetch' => true,
        ]);

        $challengeHtml = '<!DOCTYPE html><html><head><title>Just a moment...</title></head><body><div class="cf-turnstile"></div>'.str_repeat('<!-- pad -->', 80).'</body></html>';

        Http::fake([
            'https://www.carjam.co.nz/car/*' => Http::response($challengeHtml, 200),
        ]);

        $response = $this->actingAs($user)->postJson('/plate-lookup', [
            'plate' => 'XYZ789',
        ]);

        $response->assertOk()
            ->assertJsonPath('found', false)
            ->assertJsonPath('source', 'guided_fallback')
            ->assertJsonPath('requires_guided_import', true)
            ->assertJsonPath('plate', 'XYZ789')
            ->assertJsonPath('links.carjam', 'https://www.carjam.co.nz/car/?plate=XYZ789')
            ->assertJsonPath('links.rightcar', 'https://rightcar.govt.nz/detail?plate=XYZ789');
    }
}
