<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessServiceIngestionJob;
use App\Models\ServiceEvent;
use App\Models\ServiceIngestion;
use App\Models\Vehicle;
use App\Models\Workshop;
use App\Services\AttachmentService;
use App\Services\Ingestion\DocumentExtractionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ServiceIngestionController extends Controller
{
    public function __construct(
        private readonly AttachmentService $attachments,
        private readonly DocumentExtractionService $extractor,
    ) {}

    public function index(): Response
    {
        $ingestions = ServiceIngestion::query()
            ->with(['vehicle:id,plate,year,make,model,nickname', 'committedEvent:id,title,serviced_at'])
            ->latest()
            ->limit(40)
            ->get()
            ->map(fn (ServiceIngestion $ing) => [
                'id' => $ing->id,
                'vehicle_id' => $ing->vehicle_id,
                'vehicle_plate' => $ing->vehicle?->plate,
                'vehicle_name' => $ing->vehicle?->displayName(),
                'source_type' => $ing->source_type,
                'status' => $ing->status,
                'ai_driver' => $ing->ai_driver,
                'confidence_level' => $ing->confidence_level,
                'file_count' => count((array) $ing->source_files_json),
                'entries_count' => count((array) data_get($ing->extracted_payload_json, 'entries', [])),
                'committed_service_event_id' => $ing->committed_service_event_id,
                'error_message' => $ing->error_message,
                'created_at' => $ing->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Ingestions/Index', [
            'ingestions' => $ingestions,
            'vehicles' => Vehicle::query()->orderByDesc('is_active')->orderBy('make')->get(['id', 'plate', 'year', 'make', 'model', 'nickname'])
                ->map(fn (Vehicle $v) => ['id' => $v->id, 'plate' => $v->plate, 'display_name' => $v->displayName()]),
            'aiConfigured' => $this->extractor->isConfigured(),
            'aiDriver' => $this->extractor->driver(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'source_type' => ['required', 'string', Rule::in(['invoice', 'handwritten_logbook'])],
            'files' => ['required', 'array', 'min:1', 'max:8'],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:20480'],
            'run_sync' => ['sometimes', 'boolean'],
        ]);

        $storedFiles = [];
        foreach ((array) $request->file('files') as $file) {
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
            $path = $file->storeAs('servicelog/ingestions', Str::uuid().'.'.$ext, 'local');
            $storedFiles[] = [
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => (string) ($file->getMimeType() ?: 'image/jpeg'),
                'size_bytes' => (int) ($file->getSize() ?: 0),
            ];
        }

        $ingestion = ServiceIngestion::query()->create([
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'created_by' => $request->user()?->id,
            'source_type' => $validated['source_type'],
            'status' => 'pending',
            'ai_driver' => $this->extractor->driver(),
            'source_files_json' => $storedFiles,
        ]);

        // If AI is not configured or run_sync is requested, run immediately so review is instant;
        // otherwise dispatch to queue worker.
        if (! $this->extractor->isConfigured() || (bool) ($validated['run_sync'] ?? false) || config('queue.default') === 'sync') {
            ProcessServiceIngestionJob::dispatchSync($ingestion->id);
        } else {
            ProcessServiceIngestionJob::dispatch($ingestion->id);
        }

        return redirect()->route('ingestions.show', $ingestion);
    }

    public function show(ServiceIngestion $ingestion): Response
    {
        $ingestion->load('vehicle');

        return Inertia::render('Ingestions/Review', [
            'ingestion' => [
                'id' => $ingestion->id,
                'vehicle_id' => $ingestion->vehicle_id,
                'source_type' => $ingestion->source_type,
                'status' => $ingestion->status,
                'ai_driver' => $ingestion->ai_driver,
                'confidence_level' => $ingestion->confidence_level,
                'error_message' => $ingestion->error_message,
                'committed_service_event_id' => $ingestion->committed_service_event_id,
                'source_files' => collect((array) $ingestion->source_files_json)->map(fn (array $f, int $idx) => [
                    'index' => $idx,
                    'original_name' => $f['original_name'] ?? "Page ".($idx + 1),
                    'mime_type' => $f['mime_type'] ?? 'image/jpeg',
                    'is_image' => str_starts_with((string) ($f['mime_type'] ?? ''), 'image/'),
                ])->values()->all(),
                'extracted_payload' => $ingestion->extracted_payload_json,
            ],
            'vehicles' => Vehicle::query()->orderByDesc('is_active')->orderBy('make')->get(['id', 'plate', 'year', 'make', 'model', 'nickname'])
                ->map(fn (Vehicle $v) => ['id' => $v->id, 'plate' => $v->plate, 'display_name' => $v->displayName()]),
            'workshops' => Workshop::query()->orderBy('name')->get(['id', 'name', 'type']),
        ]);
    }

    public function poll(ServiceIngestion $ingestion): JsonResponse
    {
        return response()->json([
            'id' => $ingestion->id,
            'status' => $ingestion->status,
            'vehicle_id' => $ingestion->vehicle_id,
            'confidence_level' => $ingestion->confidence_level,
            'error_message' => $ingestion->error_message,
            'extracted_payload' => $ingestion->extracted_payload_json,
        ]);
    }

    public function sourceFile(ServiceIngestion $ingestion, int $index): BinaryFileResponse
    {
        $files = (array) $ingestion->source_files_json;
        $meta = $files[$index] ?? null;
        abort_unless(is_array($meta) && ! empty($meta['path']) && Storage::disk('local')->exists($meta['path']), 404);

        return response()->file(Storage::disk('local')->path($meta['path']), [
            'Content-Type' => (string) ($meta['mime_type'] ?? 'application/octet-stream'),
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function retry(ServiceIngestion $ingestion): RedirectResponse
    {
        $ingestion->update(['status' => 'pending', 'error_message' => null]);

        if (! $this->extractor->isConfigured() || config('queue.default') === 'sync') {
            ProcessServiceIngestionJob::dispatchSync($ingestion->id);
        } else {
            ProcessServiceIngestionJob::dispatch($ingestion->id);
        }

        return back()->with('success', 'Re-running document extraction.');
    }

    public function commit(Request $request, ServiceIngestion $ingestion): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'attach_source_files' => ['sometimes', 'boolean'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.selected' => ['sometimes', 'boolean'],
            'entries.*.serviced_at' => ['required', 'date'],
            'entries.*.odometer_km' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'entries.*.title' => ['required', 'string', 'max:200'],
            'entries.*.category' => ['required', 'string', Rule::in([
                'routine_service', 'repair', 'wof_cof', 'tyres', 'brakes', 'battery', 'diagnostics', 'body_glass', 'compliance', 'other',
            ])],
            'entries.*.workshop_id' => ['nullable', 'integer', 'exists:workshops,id'],
            'entries.*.workshop_name' => ['nullable', 'string', 'max:150'],
            'entries.*.performed_by' => ['nullable', 'string', 'max:150'],
            'entries.*.invoice_number' => ['nullable', 'string', 'max:80'],
            'entries.*.labour_cost' => ['nullable', 'numeric', 'min:0'],
            'entries.*.parts_cost' => ['nullable', 'numeric', 'min:0'],
            'entries.*.total_cost' => ['nullable', 'numeric', 'min:0'],
            'entries.*.gst_included' => ['sometimes', 'boolean'],
            'entries.*.summary' => ['nullable', 'string', 'max:5000'],
            'entries.*.recommendations' => ['nullable', 'string', 'max:3000'],
            'entries.*.items' => ['nullable', 'array'],
            'entries.*.items.*.item_type' => ['required', 'string', Rule::in(['part', 'consumable', 'labour', 'fee'])],
            'entries.*.items.*.category' => ['nullable', 'string', 'max:48'],
            'entries.*.items.*.name' => ['required', 'string', 'max:200'],
            'entries.*.items.*.brand' => ['nullable', 'string', 'max:80'],
            'entries.*.items.*.part_number' => ['nullable', 'string', 'max:80'],
            'entries.*.items.*.specification' => ['nullable', 'string', 'max:120'],
            'entries.*.items.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'entries.*.items.*.unit' => ['nullable', 'string', 'max:24'],
            'entries.*.items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'entries.*.items.*.total_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $selectedEntries = array_values(array_filter(
            $validated['entries'],
            fn (array $e) => (bool) ($e['selected'] ?? true),
        ));

        if ($selectedEntries === []) {
            return back()->withErrors(['entries' => 'Select at least one entry to commit.']);
        }

        $vehicle = Vehicle::query()->findOrFail($validated['vehicle_id']);
        $attachFiles = (bool) ($validated['attach_source_files'] ?? true);
        $attachmentCategory = $ingestion->source_type === 'handwritten_logbook' ? 'logbook_page' : 'invoice';

        $createdEvents = DB::transaction(function () use ($request, $ingestion, $vehicle, $selectedEntries, $attachFiles, $attachmentCategory): array {
            $events = [];

            foreach ($selectedEntries as $entry) {
                $workshopId = $entry['workshop_id'] ?? null;
                if (! $workshopId && ! empty($entry['workshop_name'])) {
                    $name = trim((string) $entry['workshop_name']);
                    $existing = Workshop::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
                    $workshopId = $existing?->id ?? Workshop::query()->create([
                        'name' => $name,
                        'type' => str_contains(strtolower($name), 'diy') ? 'diy' : 'garage',
                    ])->id;
                }

                $event = $vehicle->serviceEvents()->create([
                    'workshop_id' => $workshopId,
                    'created_by' => $request->user()?->id,
                    'serviced_at' => $entry['serviced_at'],
                    'odometer_km' => $entry['odometer_km'] ?? null,
                    'title' => $entry['title'],
                    'category' => $entry['category'],
                    'performed_by' => $entry['performed_by'] ?? null,
                    'invoice_number' => $entry['invoice_number'] ?? null,
                    'labour_cost' => $entry['labour_cost'] ?? null,
                    'parts_cost' => $entry['parts_cost'] ?? null,
                    'total_cost' => $entry['total_cost'] ?? null,
                    'gst_included' => (bool) ($entry['gst_included'] ?? true),
                    'summary' => $entry['summary'] ?? null,
                    'recommendations' => $entry['recommendations'] ?? null,
                ]);

                foreach ((array) ($entry['items'] ?? []) as $item) {
                    $qty = isset($item['quantity']) && $item['quantity'] !== '' ? (float) $item['quantity'] : 1.0;
                    $unitCost = isset($item['unit_cost']) && $item['unit_cost'] !== '' ? (float) $item['unit_cost'] : null;
                    $totalCost = isset($item['total_cost']) && $item['total_cost'] !== ''
                        ? (float) $item['total_cost']
                        : ($unitCost !== null ? round($qty * $unitCost, 2) : null);

                    $event->items()->create([
                        'item_type' => $item['item_type'],
                        'category' => $item['category'] ?? null,
                        'name' => $item['name'],
                        'brand' => $item['brand'] ?? null,
                        'part_number' => $item['part_number'] ?? null,
                        'specification' => $item['specification'] ?? null,
                        'quantity' => $qty,
                        'unit' => $item['unit'] ?? null,
                        'unit_cost' => $unitCost,
                        'total_cost' => $totalCost,
                    ]);
                }

                if ($event->odometer_km !== null) {
                    $event->odometerReading()->create([
                        'vehicle_id' => $vehicle->id,
                        'created_by' => $request->user()?->id,
                        'recorded_at' => $event->serviced_at->format('Y-m-d'),
                        'odometer_km' => $event->odometer_km,
                        'source' => 'service_event',
                        'notes' => $event->title,
                    ]);
                }

                if ($attachFiles) {
                    foreach ((array) $ingestion->source_files_json as $sourceFile) {
                        $this->attachments->attachExistingFile(
                            event: $event,
                            sourceFile: $sourceFile,
                            category: $attachmentCategory,
                            caption: $ingestion->source_type === 'handwritten_logbook'
                                ? 'Scanned handwritten logbook page'
                                : 'Scanned garage invoice',
                            userId: $request->user()?->id,
                        );
                    }
                }

                $events[] = $event;
            }

            $ingestion->update([
                'vehicle_id' => $vehicle->id,
                'status' => 'committed',
                'committed_service_event_id' => $events[0]->id,
            ]);

            return $events;
        });

        if (count($createdEvents) === 1) {
            return redirect()->route('service-events.show', $createdEvents[0])
                ->with('success', 'Service entry created from scan and source files attached.');
        }

        return redirect()->route('vehicles.show', $vehicle)
            ->with('success', count($createdEvents).' service entries imported from logbook scan.');
    }

    public function destroy(ServiceIngestion $ingestion): RedirectResponse
    {
        foreach ((array) $ingestion->source_files_json as $f) {
            if (! empty($f['path']) && Storage::disk('local')->exists($f['path'])) {
                Storage::disk('local')->delete($f['path']);
            }
        }

        $ingestion->delete();

        return redirect()->route('ingestions.index')
            ->with('success', 'Scan draft discarded.');
    }
}
