<?php

namespace Tests\Feature;

use App\Models\ServiceAttachment;
use App\Models\ServiceEvent;
use App\Models\ServiceIngestion;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceEventAndIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_service_event_stores_items_attachment_and_syncs_odometer_reading(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['is_admin' => true]);
        $vehicle = Vehicle::query()->create([
            'created_by' => $user->id,
            'plate' => 'NZH410',
            'make' => 'Toyota',
            'model' => 'Hilux',
            'year' => 2019,
            'fuel_type' => 'diesel',
        ]);

        $photo = UploadedFile::fake()->image('garage-invoice.jpg', 900, 600);

        $response = $this->actingAs($user)->post("/vehicles/{$vehicle->id}/service-events", [
            'serviced_at' => '2025-10-12',
            'odometer_km' => 112450,
            'title' => '110,000 km Diesel Oil & Filter Service',
            'category' => 'routine_service',
            'new_workshop_name' => 'Aotea Automotive',
            'invoice_number' => 'INV-2025-1042',
            'labour_cost' => 160.00,
            'parts_cost' => 210.00,
            'total_cost' => 370.00,
            'gst_included' => true,
            'summary' => 'Changed engine oil, oil filter, and checked driveline.',
            'items' => [
                [
                    'item_type' => 'consumable',
                    'category' => 'engine_oil',
                    'name' => 'Penrite Enviro+ 5W-30',
                    'brand' => 'Penrite',
                    'specification' => '5W-30 C2/C3',
                    'quantity' => 7.5,
                    'unit' => 'L',
                    'unit_cost' => 22.00,
                    'total_cost' => 165.00,
                ],
                [
                    'item_type' => 'part',
                    'category' => 'oil_filter',
                    'name' => 'Ryco Oil Filter',
                    'brand' => 'Ryco',
                    'part_number' => 'R2726P',
                    'quantity' => 1,
                    'unit' => 'each',
                    'unit_cost' => 45.00,
                    'total_cost' => 45.00,
                ],
            ],
            'attachments' => [$photo],
            'attachment_categories' => ['invoice'],
            'attachment_captions' => ['Paid garage invoice'],
        ]);

        $event = ServiceEvent::query()->first();
        $this->assertNotNull($event);
        $response->assertRedirect(route('service-events.show', $event));

        $this->assertDatabaseHas('workshops', ['name' => 'Aotea Automotive']);
        $this->assertSame(2, $event->items()->count());

        $this->assertDatabaseHas('odometer_readings', [
            'vehicle_id' => $vehicle->id,
            'service_event_id' => $event->id,
            'odometer_km' => 112450,
            'source' => 'service_event',
        ]);

        $attachment = ServiceAttachment::query()->where('service_event_id', $event->id)->first();
        $this->assertNotNull($attachment);
        $this->assertSame('invoice', $attachment->category);
        Storage::disk('local')->assertExists($attachment->disk_path);

        if (extension_loaded('gd')) {
            $this->assertNotNull($attachment->thumbnail_path);
            Storage::disk('local')->assertExists($attachment->thumbnail_path);
        }

        $this->actingAs($user)->get("/attachments/{$attachment->id}")->assertOk();
    }

    public function test_ai_vision_ingestion_extracts_multi_entry_handwritten_logbook_and_commits_cleanly(): void
    {
        Storage::fake('local');

        config([
            'services.ai_vision.driver' => 'gemini',
            'services.ai_vision.gemini.api_key' => 'test-gemini-key',
            'services.ai_vision.gemini.model' => 'gemini-2.5-flash',
            'services.ai_vision.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        $user = User::factory()->create(['is_admin' => true]);
        $vehicle = Vehicle::query()->create([
            'created_by' => $user->id,
            'plate' => 'KBC824',
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2021,
            'fuel_type' => 'hybrid',
        ]);

        $extractedPayload = [
            'confidence_level' => 'high',
            'detected_plate' => 'KBC824',
            'entries' => [
                [
                    'serviced_at' => '2024-06-15',
                    'odometer_km' => 42000,
                    'title' => '40,000 km Hybrid Oil Service',
                    'category' => 'routine_service',
                    'workshop_name' => 'North Shore Hybrid Specialists',
                    'performed_by' => 'Sam',
                    'invoice_number' => 'LOG-420',
                    'labour_cost' => 110.00,
                    'parts_cost' => 135.00,
                    'total_cost' => 245.00,
                    'gst_included' => true,
                    'summary' => 'Oil and filter change, hybrid battery fan cleaned.',
                    'recommendations' => null,
                    'low_confidence_fields' => [],
                    'items' => [
                        [
                            'item_type' => 'consumable',
                            'category' => 'engine_oil',
                            'name' => 'Toyota 0W-16 Full Synthetic',
                            'brand' => 'Toyota',
                            'specification' => '0W-16',
                            'quantity' => 4.2,
                            'unit' => 'L',
                            'unit_cost' => 25.00,
                            'total_cost' => 105.00,
                        ],
                    ],
                ],
                [
                    'serviced_at' => '2025-06-20',
                    'odometer_km' => 54800,
                    'title' => 'WOF & Tyre Rotation',
                    'category' => 'wof_cof',
                    'workshop_name' => 'VTNZ Silverdale',
                    'performed_by' => null,
                    'invoice_number' => null,
                    'labour_cost' => 75.00,
                    'parts_cost' => 0.00,
                    'total_cost' => 75.00,
                    'gst_included' => true,
                    'summary' => 'Passed WOF inspection and rotated all four tyres.',
                    'recommendations' => 'Front tyres approx 3mm tread left.',
                    'low_confidence_fields' => [],
                    'items' => [],
                ],
            ],
        ];

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode($extractedPayload),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $scanImage = UploadedFile::fake()->image('handwritten-logbook.jpg', 1000, 750);

        $uploadResponse = $this->actingAs($user)->post('/ingestions', [
            'source_type' => 'handwritten_logbook',
            'files' => [$scanImage],
            'run_sync' => true,
        ]);

        $ingestion = ServiceIngestion::query()->first();
        $this->assertNotNull($ingestion);
        $uploadResponse->assertRedirect(route('ingestions.show', $ingestion));

        $ingestion->refresh();
        $this->assertSame('ready_for_review', $ingestion->status);
        $this->assertSame($vehicle->id, $ingestion->vehicle_id);
        $this->assertCount(2, $ingestion->extracted_payload_json['entries']);

        $this->actingAs($user)
            ->getJson("/ingestions/{$ingestion->id}/poll")
            ->assertOk()
            ->assertJsonPath('status', 'ready_for_review')
            ->assertJsonPath('vehicle_id', $vehicle->id);

        $commitEntries = array_map(
            fn (array $entry) => [...$entry, 'selected' => true],
            $ingestion->extracted_payload_json['entries'],
        );

        $commitResponse = $this->actingAs($user)->post("/ingestions/{$ingestion->id}/commit", [
            'vehicle_id' => $vehicle->id,
            'attach_source_files' => true,
            'entries' => $commitEntries,
        ]);

        $commitResponse->assertRedirect(route('vehicles.show', $vehicle));

        $ingestion->refresh();
        $this->assertSame('committed', $ingestion->status);

        $events = $vehicle->serviceEvents()->get();
        $this->assertCount(2, $events);

        $this->assertDatabaseHas('odometer_readings', [
            'vehicle_id' => $vehicle->id,
            'odometer_km' => 42000,
            'source' => 'service_event',
        ]);
        $this->assertDatabaseHas('odometer_readings', [
            'vehicle_id' => $vehicle->id,
            'odometer_km' => 54800,
            'source' => 'service_event',
        ]);

        $attachments = ServiceAttachment::query()->whereIn('service_event_id', $events->pluck('id'))->get();
        $this->assertCount(2, $attachments);
        foreach ($attachments as $att) {
            $this->assertSame('logbook_page', $att->category);
            Storage::disk('local')->assertExists($att->disk_path);
        }
    }
}
