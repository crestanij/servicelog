<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceSchedule;
use App\Models\ServiceEvent;
use App\Models\Vehicle;
use App\Models\Workshop;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ServiceEventController extends Controller
{
    public function __construct(
        private readonly AttachmentService $attachments,
    ) {}

    public function create(Request $request, Vehicle $vehicle): Response
    {
        return Inertia::render('ServiceEvents/Create', [
            'vehicle' => [
                'id' => $vehicle->id,
                'plate' => $vehicle->plate,
                'display_name' => $vehicle->displayName(),
                'latest_km' => $vehicle->latestOdometer?->odometer_km,
            ],
            'workshops' => Workshop::query()->orderBy('name')->get(['id', 'name', 'type']),
            'schedules' => $vehicle->maintenanceSchedules()->where('enabled', true)->get(['id', 'name', 'category']),
            'defaultCategory' => $request->string('category', 'routine_service')->toString(),
        ]);
    }

    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $this->validateEvent($request);

        $event = DB::transaction(function () use ($request, $vehicle, $validated): ServiceEvent {
            $workshopId = $this->resolveWorkshopId($validated);

            $event = $vehicle->serviceEvents()->create([
                'workshop_id' => $workshopId,
                'created_by' => $request->user()?->id,
                'serviced_at' => $validated['serviced_at'],
                'odometer_km' => $validated['odometer_km'] ?? null,
                'title' => $validated['title'],
                'category' => $validated['category'],
                'performed_by' => $validated['performed_by'] ?? null,
                'invoice_number' => $validated['invoice_number'] ?? null,
                'labour_cost' => $validated['labour_cost'] ?? null,
                'parts_cost' => $validated['parts_cost'] ?? null,
                'total_cost' => $validated['total_cost'] ?? null,
                'gst_included' => (bool) ($validated['gst_included'] ?? true),
                'summary' => $validated['summary'] ?? null,
                'recommendations' => $validated['recommendations'] ?? null,
            ]);

            $this->syncItems($event, $validated['items'] ?? []);
            $this->syncOdometerReading($event, $request->user()?->id);

            // Optional maintenance schedule completion updates
            if (! empty($validated['completed_schedule_ids'])) {
                MaintenanceSchedule::query()
                    ->where('vehicle_id', $vehicle->id)
                    ->whereIn('id', $validated['completed_schedule_ids'])
                    ->update([
                        'last_completed_at' => $event->serviced_at->format('Y-m-d'),
                        'last_completed_km' => $event->odometer_km,
                        'last_service_event_id' => $event->id,
                    ]);
            }

            // Optional WOF / Rego expiry update right from the service event
            if (! empty($validated['update_wof_expires_at'])) {
                $vehicle->update(['wof_expires_at' => $validated['update_wof_expires_at']]);
            }

            if ($request->hasFile('attachments')) {
                $categories = (array) $request->input('attachment_categories', []);
                $captions = (array) $request->input('attachment_captions', []);
                foreach ((array) $request->file('attachments') as $index => $file) {
                    $this->attachments->storeForEvent(
                        event: $event,
                        file: $file,
                        category: (string) ($categories[$index] ?? 'photo'),
                        caption: isset($captions[$index]) ? (string) $captions[$index] : null,
                        userId: $request->user()?->id,
                    );
                }
            }

            return $event;
        });

        return redirect()->route('service-events.show', $event)
            ->with('success', 'Service log entry recorded.');
    }

    public function show(ServiceEvent $serviceEvent): Response
    {
        $serviceEvent->load(['vehicle', 'workshop', 'items', 'attachments', 'creator:id,name']);

        return Inertia::render('ServiceEvents/Show', [
            'vehicle' => [
                'id' => $serviceEvent->vehicle->id,
                'plate' => $serviceEvent->vehicle->plate,
                'display_name' => $serviceEvent->vehicle->displayName(),
            ],
            'event' => [
                'id' => $serviceEvent->id,
                'serviced_at' => $serviceEvent->serviced_at->format('Y-m-d'),
                'odometer_km' => $serviceEvent->odometer_km,
                'title' => $serviceEvent->title,
                'category' => $serviceEvent->category,
                'workshop' => $serviceEvent->workshop?->only(['id', 'name', 'type', 'phone', 'address']),
                'performed_by' => $serviceEvent->performed_by,
                'invoice_number' => $serviceEvent->invoice_number,
                'labour_cost' => $serviceEvent->labour_cost ? (float) $serviceEvent->labour_cost : null,
                'parts_cost' => $serviceEvent->parts_cost ? (float) $serviceEvent->parts_cost : null,
                'total_cost' => $serviceEvent->total_cost ? (float) $serviceEvent->total_cost : null,
                'gst_included' => $serviceEvent->gst_included,
                'summary' => $serviceEvent->summary,
                'recommendations' => $serviceEvent->recommendations,
                'recommendations_resolved' => $serviceEvent->recommendations_resolved,
                'created_by_name' => $serviceEvent->creator?->name,
                'items' => $serviceEvent->items->map(fn ($item) => [
                    'id' => $item->id,
                    'item_type' => $item->item_type,
                    'category' => $item->category,
                    'name' => $item->name,
                    'brand' => $item->brand,
                    'part_number' => $item->part_number,
                    'specification' => $item->specification,
                    'quantity' => (float) $item->quantity,
                    'unit' => $item->unit,
                    'unit_cost' => $item->unit_cost ? (float) $item->unit_cost : null,
                    'total_cost' => $item->total_cost ? (float) $item->total_cost : null,
                    'warranty_months' => $item->warranty_months,
                    'warranty_km' => $item->warranty_km,
                ])->all(),
                'attachments' => $serviceEvent->attachments->map(fn ($att) => [
                    'id' => $att->id,
                    'category' => $att->category,
                    'original_filename' => $att->original_filename,
                    'mime_type' => $att->mime_type,
                    'is_image' => $att->isImage(),
                    'has_thumbnail' => filled($att->thumbnail_path),
                    'caption' => $att->caption,
                    'size_bytes' => $att->size_bytes,
                ])->all(),
            ],
        ]);
    }

    public function edit(ServiceEvent $serviceEvent): Response
    {
        $serviceEvent->load(['vehicle', 'items']);

        return Inertia::render('ServiceEvents/Edit', [
            'vehicle' => [
                'id' => $serviceEvent->vehicle->id,
                'plate' => $serviceEvent->vehicle->plate,
                'display_name' => $serviceEvent->vehicle->displayName(),
            ],
            'event' => [
                ...$serviceEvent->toArray(),
                'serviced_at' => $serviceEvent->serviced_at->format('Y-m-d'),
            ],
            'workshops' => Workshop::query()->orderBy('name')->get(['id', 'name', 'type']),
        ]);
    }

    public function update(Request $request, ServiceEvent $serviceEvent): RedirectResponse
    {
        $validated = $this->validateEvent($request);

        DB::transaction(function () use ($request, $serviceEvent, $validated): void {
            $workshopId = $this->resolveWorkshopId($validated);

            $serviceEvent->update([
                'workshop_id' => $workshopId,
                'serviced_at' => $validated['serviced_at'],
                'odometer_km' => $validated['odometer_km'] ?? null,
                'title' => $validated['title'],
                'category' => $validated['category'],
                'performed_by' => $validated['performed_by'] ?? null,
                'invoice_number' => $validated['invoice_number'] ?? null,
                'labour_cost' => $validated['labour_cost'] ?? null,
                'parts_cost' => $validated['parts_cost'] ?? null,
                'total_cost' => $validated['total_cost'] ?? null,
                'gst_included' => (bool) ($validated['gst_included'] ?? true),
                'summary' => $validated['summary'] ?? null,
                'recommendations' => $validated['recommendations'] ?? null,
            ]);

            $this->syncItems($serviceEvent, $validated['items'] ?? []);
            $this->syncOdometerReading($serviceEvent, $request->user()?->id);
        });

        return redirect()->route('service-events.show', $serviceEvent)
            ->with('success', 'Service entry updated.');
    }

    public function toggleRecommendation(ServiceEvent $serviceEvent): RedirectResponse
    {
        $serviceEvent->update([
            'recommendations_resolved' => ! $serviceEvent->recommendations_resolved,
        ]);

        return back()->with('success', $serviceEvent->recommendations_resolved ? 'Advisory marked resolved.' : 'Advisory reopened.');
    }

    public function destroy(ServiceEvent $serviceEvent): RedirectResponse
    {
        $vehicleId = $serviceEvent->vehicle_id;

        foreach ($serviceEvent->attachments as $att) {
            $this->attachments->delete($att);
        }

        $serviceEvent->delete();

        return redirect()->route('vehicles.show', $vehicleId)
            ->with('success', 'Service entry deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'serviced_at' => ['required', 'date'],
            'odometer_km' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', Rule::in([
                'routine_service', 'repair', 'wof_cof', 'tyres', 'brakes', 'battery', 'diagnostics', 'body_glass', 'compliance', 'other',
            ])],
            'workshop_id' => ['nullable', 'integer', 'exists:workshops,id'],
            'new_workshop_name' => ['nullable', 'string', 'max:150'],
            'performed_by' => ['nullable', 'string', 'max:150'],
            'invoice_number' => ['nullable', 'string', 'max:80'],
            'labour_cost' => ['nullable', 'numeric', 'min:0'],
            'parts_cost' => ['nullable', 'numeric', 'min:0'],
            'total_cost' => ['nullable', 'numeric', 'min:0'],
            'gst_included' => ['sometimes', 'boolean'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'recommendations' => ['nullable', 'string', 'max:3000'],
            'completed_schedule_ids' => ['nullable', 'array'],
            'completed_schedule_ids.*' => ['integer'],
            'update_wof_expires_at' => ['nullable', 'date'],
            'items' => ['nullable', 'array'],
            'items.*.item_type' => ['required', 'string', Rule::in(['part', 'consumable', 'labour', 'fee'])],
            'items.*.category' => ['nullable', 'string', 'max:48'],
            'items.*.name' => ['required', 'string', 'max:200'],
            'items.*.brand' => ['nullable', 'string', 'max:80'],
            'items.*.part_number' => ['nullable', 'string', 'max:80'],
            'items.*.specification' => ['nullable', 'string', 'max:120'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit' => ['nullable', 'string', 'max:24'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.total_cost' => ['nullable', 'numeric', 'min:0'],
            'items.*.warranty_months' => ['nullable', 'integer', 'min:0', 'max:240'],
            'items.*.warranty_km' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'attachments' => ['nullable', 'array', 'max:12'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:20480'],
            'attachment_categories' => ['nullable', 'array'],
            'attachment_captions' => ['nullable', 'array'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveWorkshopId(array $validated): ?int
    {
        if (! empty($validated['workshop_id'])) {
            return (int) $validated['workshop_id'];
        }

        $newName = trim((string) ($validated['new_workshop_name'] ?? ''));
        if ($newName !== '') {
            $existing = Workshop::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($newName)])->first();
            if ($existing) {
                return $existing->id;
            }

            return Workshop::query()->create([
                'name' => $newName,
                'type' => str_contains(strtolower($newName), 'diy') ? 'diy' : 'garage',
            ])->id;
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function syncItems(ServiceEvent $event, array $items): void
    {
        $event->items()->delete();
        foreach ($items as $item) {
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
                'warranty_months' => $item['warranty_months'] ?? null,
                'warranty_km' => $item['warranty_km'] ?? null,
            ]);
        }
    }

    private function syncOdometerReading(ServiceEvent $event, ?int $userId): void
    {
        if ($event->odometer_km === null) {
            $event->odometerReading()->delete();

            return;
        }

        $event->odometerReading()->updateOrCreate(
            ['service_event_id' => $event->id],
            [
                'vehicle_id' => $event->vehicle_id,
                'created_by' => $userId,
                'recorded_at' => $event->serviced_at->format('Y-m-d'),
                'odometer_km' => $event->odometer_km,
                'source' => 'service_event',
                'notes' => $event->title,
            ],
        );
    }
}
