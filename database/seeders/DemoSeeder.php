<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use App\Models\Workshop;
use App\Services\MaintenanceScheduleService;
use App\Services\UserManagementService;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(UserManagementService $users, MaintenanceScheduleService $schedules): void
    {
        $admin = $users->findByEmail('demo@servicelog.nz') ?? $users->createUser(
            name: 'Demo Owner',
            email: 'demo@servicelog.nz',
            password: 'password123',
            isAdmin: true,
        );

        $garage = Workshop::query()->firstOrCreate(
            ['name' => 'Aotea Automotive & Mechanical'],
            ['type' => 'garage', 'phone' => '09 555 0142', 'address' => '18 Forge Road, Silverdale, Auckland']
        );

        $diy = Workshop::query()->firstOrCreate(
            ['name' => 'DIY / Home Garage'],
            ['type' => 'diy', 'notes' => 'Home servicing & routine consumables']
        );

        $vtnz = Workshop::query()->firstOrCreate(
            ['name' => 'VTNZ Testing Station'],
            ['type' => 'testing_station']
        );

        $hilux = Vehicle::query()->firstOrCreate(
            ['plate' => 'NZH410'],
            [
                'created_by' => $admin->id,
                'nickname' => 'Family Hilux',
                'make' => 'Toyota',
                'model' => 'Hilux',
                'submodel' => 'SR5 4WD Double Cab',
                'year' => 2019,
                'colour' => 'Graphite',
                'vin' => 'MR0HA3CD000412891',
                'fuel_type' => 'diesel',
                'engine_cc' => 2755,
                'transmission' => '6-Speed Automatic',
                'body_style' => 'Utility',
                'first_registered_nz_at' => '2019-06-14',
                'wof_expires_at' => now()->addDays(24)->format('Y-m-d'),
                'rego_expires_at' => now()->addDays(112)->format('Y-m-d'),
                'ruc_enabled' => true,
                'ruc_paid_to_km' => 115000,
                'ruc_licence_number' => 'RUC-8841209',
                'specs_json' => [
                    'oil_grade' => '5W-30 C2/C3 Low-SAPS',
                    'oil_capacity' => '7.5 L',
                    'tyre_size' => '265/60R18',
                    'tyre_pressure' => '34 PSI (40 PSI towing)',
                    'battery' => 'N70ZZL MF',
                ],
                'external_source' => 'carjam_paste_parser',
                'external_synced_at' => now(),
            ]
        );

        $schedules->seedDefaultsForVehicle($hilux);

        // Historical CarJam WOF readings + recent service events
        $history = [
            ['2021-06-10', 34200, 'carjam_import', 'WOF inspection (CarJam)'],
            ['2022-06-14', 52800, 'carjam_import', 'WOF inspection (CarJam)'],
            ['2023-06-19', 71450, 'carjam_import', 'WOF inspection (CarJam)'],
            ['2024-06-21', 89100, 'carjam_import', 'WOF inspection (CarJam)'],
            ['2025-06-18', 105400, 'carjam_import', 'WOF inspection (CarJam)'],
        ];

        foreach ($history as [$date, $km, $source, $notes]) {
            $hilux->odometerReadings()->firstOrCreate(
                ['recorded_at' => $date, 'odometer_km' => $km],
                ['created_by' => $admin->id, 'source' => $source, 'notes' => $notes]
            );
        }

        $ev1 = $hilux->serviceEvents()->firstOrCreate(
            ['serviced_at' => '2025-08-12', 'title' => '105,000 km Diesel Oil & Filter Service'],
            [
                'workshop_id' => $garage->id,
                'created_by' => $admin->id,
                'odometer_km' => 106820,
                'category' => 'routine_service',
                'invoice_number' => 'INV-2025-0841',
                'labour_cost' => 165.00,
                'parts_cost' => 248.50,
                'total_cost' => 413.50,
                'gst_included' => true,
                'summary' => 'Full diesel service, engine oil & filter, fuel filter drain, underbody inspection.',
                'recommendations' => 'Front brake pads approx 4mm remaining — recheck at next service.',
            ]
        );

        if ($ev1->items()->count() === 0) {
            $ev1->items()->createMany([
                ['item_type' => 'consumable', 'category' => 'engine_oil', 'name' => 'Penrite Enviro+ C2/C3 5W-30', 'brand' => 'Penrite', 'specification' => '5W-30 Low-SAPS', 'quantity' => 7.5, 'unit' => 'L', 'unit_cost' => 22.00, 'total_cost' => 165.00],
                ['item_type' => 'part', 'category' => 'oil_filter', 'name' => 'Oil Filter Cartridge', 'brand' => 'Ryco', 'part_number' => 'R2726P', 'quantity' => 1, 'unit' => 'each', 'unit_cost' => 34.50, 'total_cost' => 34.50],
                ['item_type' => 'part', 'category' => 'air_filter', 'name' => 'Air Filter Element', 'brand' => 'Ryco', 'part_number' => 'A1906', 'quantity' => 1, 'unit' => 'each', 'unit_cost' => 49.00, 'total_cost' => 49.00],
            ]);
            $ev1->odometerReading()->updateOrCreate(
                ['service_event_id' => $ev1->id],
                ['vehicle_id' => $hilux->id, 'created_by' => $admin->id, 'recorded_at' => '2025-08-12', 'odometer_km' => 106820, 'source' => 'service_event', 'notes' => $ev1->title]
            );
        }

        $ev2 = $hilux->serviceEvents()->firstOrCreate(
            ['serviced_at' => now()->subDays(18)->format('Y-m-d'), 'title' => 'Front Brake Pads & Rotors Replacement'],
            [
                'workshop_id' => $diy->id,
                'created_by' => $admin->id,
                'odometer_km' => 114320,
                'category' => 'brakes',
                'performed_by' => 'DIY',
                'parts_cost' => 345.00,
                'total_cost' => 345.00,
                'gst_included' => true,
                'summary' => 'Replaced front pads and slotted rotors, cleaned and greased slide pins.',
            ]
        );

        if ($ev2->items()->count() === 0) {
            $ev2->items()->createMany([
                ['item_type' => 'part', 'category' => 'brake_pads', 'name' => 'Bendix 4WD Front Brake Pads', 'brand' => 'Bendix', 'part_number' => 'DB1482-4WD', 'quantity' => 1, 'unit' => 'set', 'unit_cost' => 125.00, 'total_cost' => 125.00, 'warranty_months' => 24],
                ['item_type' => 'part', 'category' => 'brake_rotors', 'name' => 'DBA Street Series Front Rotors', 'brand' => 'DBA', 'part_number' => 'DBA2728S', 'quantity' => 2, 'unit' => 'each', 'unit_cost' => 110.00, 'total_cost' => 220.00, 'warranty_months' => 24],
            ]);
            $ev2->odometerReading()->updateOrCreate(
                ['service_event_id' => $ev2->id],
                ['vehicle_id' => $hilux->id, 'created_by' => $admin->id, 'recorded_at' => $ev2->serviced_at->format('Y-m-d'), 'odometer_km' => 114320, 'source' => 'service_event', 'notes' => $ev2->title]
            );
        }

        $hilux->maintenanceSchedules()->where('name', 'Engine Oil & Filter')->update([
            'last_completed_at' => '2025-08-12',
            'last_completed_km' => 106820,
            'last_service_event_id' => $ev1->id,
        ]);

        // Second car: Hybrid Hatchback
        $corolla = Vehicle::query()->firstOrCreate(
            ['plate' => 'KBC824'],
            [
                'created_by' => $admin->id,
                'nickname' => 'Commuter Corolla',
                'make' => 'Toyota',
                'model' => 'Corolla',
                'submodel' => 'GX Hybrid',
                'year' => 2021,
                'colour' => 'Silver',
                'fuel_type' => 'hybrid',
                'engine_cc' => 1798,
                'transmission' => 'e-CVT',
                'body_style' => 'Hatchback',
                'wof_expires_at' => now()->addMonths(7)->format('Y-m-d'),
                'rego_expires_at' => now()->addMonths(4)->format('Y-m-d'),
                'ruc_enabled' => false,
                'specs_json' => [
                    'oil_grade' => '0W-16 Full Synthetic',
                    'oil_capacity' => '4.2 L',
                    'tyre_size' => '205/55R16',
                    'tyre_pressure' => '33 PSI',
                ],
            ]
        );

        $schedules->seedDefaultsForVehicle($corolla);

        foreach ([
            ['2023-04-10', 22500, 'carjam_import', 'WOF inspection'],
            ['2024-04-12', 36100, 'carjam_import', 'WOF inspection'],
            ['2025-04-15', 49400, 'carjam_import', 'WOF inspection'],
            [now()->subDays(12)->format('Y-m-d'), 61250, 'manual', 'Monthly odometer check'],
        ] as [$date, $km, $source, $notes]) {
            $corolla->odometerReadings()->firstOrCreate(
                ['recorded_at' => $date, 'odometer_km' => $km],
                ['created_by' => $admin->id, 'source' => $source, 'notes' => $notes]
            );
        }

        $ev3 = $corolla->serviceEvents()->firstOrCreate(
            ['serviced_at' => '2025-04-15', 'title' => 'WOF & Annual Hybrid Service'],
            [
                'workshop_id' => $vtnz->id,
                'created_by' => $admin->id,
                'odometer_km' => 49400,
                'category' => 'wof_cof',
                'total_cost' => 289.00,
                'gst_included' => true,
                'summary' => 'Passed WOF inspection; 0W-16 oil & filter changed, hybrid battery intake cleaned.',
            ]
        );
        $corolla->maintenanceSchedules()->where('name', 'Engine Oil & Filter')->update([
            'last_completed_at' => '2025-04-15',
            'last_completed_km' => 49400,
            'last_service_event_id' => $ev3->id,
        ]);
    }
}
