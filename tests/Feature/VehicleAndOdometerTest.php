<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Services\MaintenanceScheduleService;
use App\Services\OdometerAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class VehicleAndOdometerTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_vehicle_imports_carjam_odometer_history_and_seeds_default_schedules(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($user)->post('/vehicles', [
            'plate' => 'nzh 410',
            'nickname' => 'Family Hilux',
            'make' => 'Toyota',
            'model' => 'Hilux',
            'submodel' => 'SR5 4WD',
            'year' => 2019,
            'fuel_type' => 'diesel',
            'engine_cc' => 2755,
            'wof_expires_at' => '2026-09-15',
            'rego_expires_at' => '2026-11-30',
            'ruc_enabled' => true,
            'ruc_paid_to_km' => 120000,
            'ruc_licence_number' => 'RUC-554120',
            'seed_default_schedules' => true,
            'external_source' => 'carjam_paste_parser',
            'odometer_history' => [
                ['date' => '2023-06-15', 'km' => 70000, 'source' => 'carjam_import', 'notes' => 'WOF inspection'],
                ['date' => '2024-06-15', 'km' => 88000, 'source' => 'carjam_import', 'notes' => 'WOF inspection'],
                ['date' => '2025-06-15', 'km' => 106000, 'source' => 'carjam_import', 'notes' => 'WOF inspection'],
            ],
        ]);

        $vehicle = Vehicle::query()->where('plate', 'NZH410')->first();
        $this->assertNotNull($vehicle);
        $response->assertRedirect(route('vehicles.show', $vehicle));

        $this->assertSame(3, $vehicle->odometerReadings()->count());
        $this->assertDatabaseHas('odometer_readings', [
            'vehicle_id' => $vehicle->id,
            'odometer_km' => 106000,
            'source' => 'carjam_import',
        ]);

        $this->assertGreaterThanOrEqual(5, $vehicle->maintenanceSchedules()->count());
        $this->assertDatabaseHas('maintenance_schedules', [
            'vehicle_id' => $vehicle->id,
            'name' => 'Engine Oil & Filter',
            'interval_km' => 10000,
        ]);
    }

    public function test_logging_manual_odometer_calculates_annual_distance_projected_km_and_ruc_remaining(): void
    {
        $user = User::factory()->create(['is_admin' => true]);

        $vehicle = Vehicle::query()->create([
            'created_by' => $user->id,
            'plate' => 'DSL901',
            'make' => 'Ford',
            'model' => 'Ranger',
            'year' => 2020,
            'fuel_type' => 'diesel',
            'ruc_enabled' => true,
            'ruc_paid_to_km' => 118000,
            'ruc_licence_number' => 'RUC-90012',
        ]);

        $vehicle->odometerReadings()->createMany([
            [
                'created_by' => $user->id,
                'recorded_at' => '2024-01-01',
                'odometer_km' => 75000,
                'source' => 'carjam_import',
            ],
            [
                'created_by' => $user->id,
                'recorded_at' => '2025-01-01',
                'odometer_km' => 95000,
                'source' => 'carjam_import',
            ],
        ]);

        $response = $this->actingAs($user)->post("/vehicles/{$vehicle->id}/odometer", [
            'recorded_at' => '2025-07-02',
            'odometer_km' => 105000,
            'notes' => 'Mid-year check',
        ]);

        $response->assertRedirect();

        $analytics = app(OdometerAnalyticsService::class)->forVehicle($vehicle);
        $this->assertSame(105000, $analytics['latest_km']);
        $this->assertSame(30000, $analytics['tracked_km']);
        $this->assertNotEmpty($analytics['annual_distance']);
        $this->assertGreaterThan(18000, $analytics['projected_annual_km']);
        $this->assertLessThan(22000, $analytics['projected_annual_km']);

        $compliance = app(MaintenanceScheduleService::class)->evaluateNzCompliance($vehicle);
        $this->assertTrue($compliance['ruc']['enabled']);
        $this->assertSame(13000, $compliance['ruc']['remaining_km']);
        $this->assertSame('ok', $compliance['ruc']['status']);
        $this->assertNotNull($compliance['ruc']['estimated_runout_date']);
    }

    public function test_vehicle_exports_ics_calendar_with_wof_and_rego_events(): void
    {
        $user = User::factory()->create();

        $vehicle = Vehicle::query()->create([
            'created_by' => $user->id,
            'plate' => 'KBC824',
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2021,
            'fuel_type' => 'hybrid',
            'wof_expires_at' => '2026-08-20',
            'rego_expires_at' => '2026-10-05',
        ]);

        $response = $this->actingAs($user)->get("/vehicles/{$vehicle->id}/compliance.ics");

        $response->assertOk();
        $this->assertStringContainsString('text/calendar', (string) $response->headers->get('Content-Type'));
        $content = (string) $response->getContent();

        $this->assertStringContainsString('BEGIN:VCALENDAR', $content);
        $this->assertStringContainsString('DTSTART;VALUE=DATE:20260820', $content);
        $this->assertStringContainsString('KBC824 — WOF / COF Expiry', $content);
        $this->assertStringContainsString('DTSTART;VALUE=DATE:20261005', $content);
        $this->assertStringContainsString('KBC824 — NZ Rego Expiry', $content);
        $this->assertStringContainsString('END:VCALENDAR', $content);
    }

    public function test_resale_dossier_shows_or_hides_costs_based_on_query_parameter(): void
    {
        $user = User::factory()->create();

        $vehicle = Vehicle::query()->create([
            'created_by' => $user->id,
            'plate' => 'TRD777',
            'make' => 'Mazda',
            'model' => 'CX-5',
            'year' => 2020,
            'fuel_type' => 'petrol',
        ]);

        $event = $vehicle->serviceEvents()->create([
            'created_by' => $user->id,
            'serviced_at' => '2025-09-10',
            'odometer_km' => 62500,
            'title' => '60,000 km Annual Service',
            'category' => 'routine_service',
            'total_cost' => 425.50,
            'gst_included' => true,
            'summary' => 'Full oil, filter, and brake inspection.',
        ]);

        $event->items()->create([
            'item_type' => 'consumable',
            'category' => 'engine_oil',
            'name' => 'Castrol Edge 5W-30',
            'quantity' => 4.5,
            'unit' => 'L',
            'unit_cost' => 25.00,
            'total_cost' => 112.50,
        ]);

        $withCosts = $this->actingAs($user)->get("/vehicles/{$vehicle->id}/dossier");
        $withCosts->assertOk();
        $withCosts->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Vehicles/Dossier')
            ->where('hideCosts', false)
            ->where('events.0.total_cost', 425.5)
            ->where('events.0.items.0.total_cost', 112.5)
        );

        $hiddenCosts = $this->actingAs($user)->get("/vehicles/{$vehicle->id}/dossier?hide_costs=1");
        $hiddenCosts->assertOk();
        $hiddenCosts->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Vehicles/Dossier')
            ->where('hideCosts', true)
            ->where('events.0.total_cost', null)
            ->where('events.0.items.0.total_cost', null)
        );
    }
}
