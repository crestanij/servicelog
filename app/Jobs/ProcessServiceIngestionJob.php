<?php

namespace App\Jobs;

use App\Models\ServiceIngestion;
use App\Models\Vehicle;
use App\Services\Ingestion\DocumentExtractionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ProcessServiceIngestionJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 180;

    public function __construct(
        public readonly int $ingestionId,
    ) {}

    public function handle(DocumentExtractionService $extractor): void
    {
        $ingestion = ServiceIngestion::query()->find($this->ingestionId);
        if (! $ingestion || in_array($ingestion->status, ['committed', 'discarded'], true)) {
            return;
        }

        $ingestion->update([
            'status' => 'processing',
            'ai_driver' => $extractor->driver(),
            'error_message' => null,
        ]);

        if (! $extractor->isConfigured()) {
            $ingestion->update([
                'status' => 'ready_for_review',
                'confidence_level' => 'low',
                'error_message' => 'AI Vision API key is not configured yet (set GEMINI_API_KEY in .env). Your uploaded photo is ready below for side-by-side manual entry.',
                'extracted_payload_json' => [
                    'confidence_level' => 'low',
                    'detected_plate' => $ingestion->vehicle?->plate,
                    'entries' => [[
                        'serviced_at' => now()->format('Y-m-d'),
                        'odometer_km' => null,
                        'title' => '',
                        'category' => 'routine_service',
                        'workshop_name' => null,
                        'performed_by' => null,
                        'invoice_number' => null,
                        'labour_cost' => null,
                        'parts_cost' => null,
                        'total_cost' => null,
                        'gst_included' => true,
                        'summary' => '',
                        'recommendations' => null,
                        'low_confidence_fields' => ['title', 'serviced_at', 'odometer_km'],
                        'items' => [],
                    ]],
                ],
            ]);

            return;
        }

        try {
            $files = [];
            foreach ((array) $ingestion->source_files_json as $meta) {
                $path = (string) ($meta['path'] ?? '');
                if ($path === '' || ! Storage::disk('local')->exists($path)) {
                    continue;
                }
                $bytes = Storage::disk('local')->get($path);
                if (! is_string($bytes) || $bytes === '') {
                    continue;
                }
                $files[] = [
                    'bytes' => $bytes,
                    'mime_type' => (string) ($meta['mime_type'] ?? 'image/jpeg'),
                    'filename' => (string) ($meta['original_name'] ?? 'document.jpg'),
                ];
            }

            if ($files === []) {
                throw new \RuntimeException('No readable files were attached to this ingestion.');
            }

            $knownVehicles = Vehicle::query()
                ->where('is_active', true)
                ->get(['id', 'plate', 'year', 'make', 'model', 'nickname'])
                ->map(fn (Vehicle $v) => [
                    'id' => $v->id,
                    'plate' => $v->plate,
                    'name' => $v->displayName(),
                ])
                ->all();

            $payload = $extractor->extractServiceEntries($files, $ingestion->source_type, $knownVehicles);

            // Auto-match vehicle by plate if not selected yet
            $matchedVehicleId = $ingestion->vehicle_id;
            if (! $matchedVehicleId && ! empty($payload['detected_plate'])) {
                $plate = Vehicle::normalizePlate((string) $payload['detected_plate']);
                $matchedVehicleId = Vehicle::query()->where('plate', $plate)->value('id');
            }

            $ingestion->update([
                'vehicle_id' => $matchedVehicleId,
                'status' => 'ready_for_review',
                'extracted_payload_json' => $payload,
                'confidence_level' => (string) ($payload['confidence_level'] ?? 'medium'),
                'error_message' => null,
            ]);
        } catch (\Throwable $e) {
            $ingestion->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'extracted_payload_json' => [
                    'confidence_level' => 'low',
                    'detected_plate' => $ingestion->vehicle?->plate,
                    'entries' => [[
                        'serviced_at' => now()->format('Y-m-d'),
                        'odometer_km' => null,
                        'title' => '',
                        'category' => 'routine_service',
                        'workshop_name' => null,
                        'performed_by' => null,
                        'invoice_number' => null,
                        'labour_cost' => null,
                        'parts_cost' => null,
                        'total_cost' => null,
                        'gst_included' => true,
                        'summary' => '',
                        'recommendations' => null,
                        'low_confidence_fields' => ['title'],
                        'items' => [],
                    ]],
                ],
            ]);
        }
    }
}
