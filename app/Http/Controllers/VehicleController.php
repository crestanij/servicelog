<?php

namespace App\Http\Controllers;

use App\Models\OdometerReading;
use App\Models\ServiceEvent;
use App\Models\Vehicle;
use App\Models\Workshop;
use App\Services\MaintenanceScheduleService;
use App\Services\OdometerAnalyticsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VehicleController extends Controller
{
    public function __construct(
        private readonly OdometerAnalyticsService $analytics,
        private readonly MaintenanceScheduleService $schedules,
    ) {}

    public function index(): Response
    {
        $vehicles = Vehicle::query()
            ->with(['latestOdometer'])
            ->withCount('serviceEvents')
            ->orderByDesc('is_active')
            ->orderBy('make')
            ->orderBy('model')
            ->get()
            ->map(function (Vehicle $v): array {
                $stats = $this->analytics->forVehicle($v);
                $compliance = $this->schedules->evaluateNzCompliance($v);

                return [
                    'id' => $v->id,
                    'plate' => $v->plate,
                    'nickname' => $v->nickname,
                    'display_name' => $v->displayName(),
                    'make' => $v->make,
                    'model' => $v->model,
                    'submodel' => $v->submodel,
                    'year' => $v->year,
                    'colour' => $v->colour,
                    'fuel_type' => $v->fuel_type,
                    'engine_cc' => $v->engine_cc,
                    'is_active' => $v->is_active,
                    'has_photo' => filled($v->photo_path),
                    'latest_km' => $stats['latest_km'],
                    'projected_annual_km' => $stats['projected_annual_km'],
                    'total_spend' => $stats['total_spend'],
                    'service_count' => $v->service_events_count,
                    'compliance' => $compliance,
                ];
            });

        return Inertia::render('Vehicles/Index', [
            'vehicles' => $vehicles,
        ]);
    }

    public function create(Request $request): Response
    {
        $mcp = app(\App\Services\PlateLookup\CarJamMcpClient::class);

        return Inertia::render('Vehicles/Create', [
            'prefillPlate' => $request->string('plate')->toString(),
            'bookmarkletText' => $request->string('import_text')->toString(),
            'aiConfigured' => app(\App\Services\Ingestion\DocumentExtractionService::class)->isConfigured(),
            'carjamMcpConfigured' => $mcp->isConfigured(),
            'carjamApiConfigured' => filled(config('services.plate_lookup.carjam_api_key')),
            'appUrl' => rtrim((string) config('app.url'), '/'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'plate' => Vehicle::normalizePlate((string) $request->input('plate', '')),
        ]);

        $validated = $request->validate([
            'plate' => ['required', 'string', 'max:16', 'unique:vehicles,plate'],
            'nickname' => ['nullable', 'string', 'max:100'],
            'make' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:100'],
            'submodel' => ['nullable', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'colour' => ['nullable', 'string', 'max:64'],
            'vin' => ['nullable', 'string', 'max:32'],
            'chassis' => ['nullable', 'string', 'max:32'],
            'fuel_type' => ['required', 'string', Rule::in(['petrol', 'diesel', 'hybrid', 'phev', 'ev', 'lpg', 'other'])],
            'engine_cc' => ['nullable', 'integer', 'min:50', 'max:20000'],
            'transmission' => ['nullable', 'string', 'max:48'],
            'body_style' => ['nullable', 'string', 'max:64'],
            'first_registered_nz_at' => ['nullable', 'date'],
            'purchased_at' => ['nullable', 'date'],
            'wof_expires_at' => ['nullable', 'date'],
            'rego_expires_at' => ['nullable', 'date'],
            'ruc_enabled' => ['sometimes', 'boolean'],
            'ruc_paid_to_km' => ['nullable', 'integer', 'min:0'],
            'ruc_licence_number' => ['nullable', 'string', 'max:64'],
            'specs_json' => ['nullable', 'array'],
            'external_source' => ['nullable', 'string', 'max:48'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'initial_odometer_km' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'initial_odometer_date' => ['nullable', 'date'],
            'seed_default_schedules' => ['sometimes', 'boolean'],
            'odometer_history' => ['nullable', 'array'],
            'odometer_history.*.date' => ['required_with:odometer_history', 'date'],
            'odometer_history.*.km' => ['required_with:odometer_history', 'integer', 'min:0', 'max:5000000'],
            'odometer_history.*.source' => ['nullable', 'string', 'max:32'],
            'odometer_history.*.notes' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'max:12288'],
        ]);

        $vehicle = DB::transaction(function () use ($validated, $request): Vehicle {
            $photoPath = null;
            if ($request->hasFile('photo')) {
                $ext = strtolower($request->file('photo')->getClientOriginalExtension() ?: 'jpg');
                $photoPath = $request->file('photo')->storeAs('servicelog/vehicle-photos', Str::uuid().'.'.$ext, 'local');
            }

            $vehicle = Vehicle::query()->create([
                'created_by' => $request->user()?->id,
                'plate' => $validated['plate'],
                'nickname' => $validated['nickname'] ?? null,
                'make' => $validated['make'],
                'model' => $validated['model'],
                'submodel' => $validated['submodel'] ?? null,
                'year' => $validated['year'] ?? null,
                'colour' => $validated['colour'] ?? null,
                'vin' => ! empty($validated['vin']) ? strtoupper($validated['vin']) : null,
                'chassis' => ! empty($validated['chassis']) ? strtoupper($validated['chassis']) : null,
                'fuel_type' => $validated['fuel_type'],
                'engine_cc' => $validated['engine_cc'] ?? null,
                'transmission' => $validated['transmission'] ?? null,
                'body_style' => $validated['body_style'] ?? null,
                'first_registered_nz_at' => $validated['first_registered_nz_at'] ?? null,
                'purchased_at' => $validated['purchased_at'] ?? null,
                'wof_expires_at' => $validated['wof_expires_at'] ?? null,
                'rego_expires_at' => $validated['rego_expires_at'] ?? null,
                'ruc_enabled' => (bool) ($validated['ruc_enabled'] ?? in_array($validated['fuel_type'], ['diesel', 'ev', 'phev'], true)),
                'ruc_paid_to_km' => $validated['ruc_paid_to_km'] ?? null,
                'ruc_licence_number' => $validated['ruc_licence_number'] ?? null,
                'specs_json' => $validated['specs_json'] ?? null,
                'photo_path' => $photoPath,
                'external_source' => $validated['external_source'] ?? null,
                'external_synced_at' => ! empty($validated['external_source']) ? now() : null,
                'notes' => $validated['notes'] ?? null,
            ]);

            if (! empty($validated['odometer_history'])) {
                foreach ($validated['odometer_history'] as $row) {
                    $vehicle->odometerReadings()->create([
                        'created_by' => $request->user()?->id,
                        'recorded_at' => $row['date'],
                        'odometer_km' => (int) $row['km'],
                        'source' => $row['source'] ?? 'carjam_import',
                        'notes' => $row['notes'] ?? 'Imported during vehicle setup',
                    ]);
                }
            }

            if (isset($validated['initial_odometer_km']) && $validated['initial_odometer_km'] !== null) {
                $vehicle->odometerReadings()->create([
                    'created_by' => $request->user()?->id,
                    'recorded_at' => $validated['initial_odometer_date'] ?? now()->format('Y-m-d'),
                    'odometer_km' => (int) $validated['initial_odometer_km'],
                    'source' => 'manual',
                    'notes' => 'Initial odometer reading',
                ]);
            }

            if ((bool) ($validated['seed_default_schedules'] ?? true)) {
                $this->schedules->seedDefaultsForVehicle($vehicle);
            }

            return $vehicle;
        });

        return redirect()->route('vehicles.show', $vehicle)
            ->with('success', "{$vehicle->displayName()} ({$vehicle->plate}) added to your garage.");
    }

    public function show(Vehicle $vehicle): Response
    {
        $analytics = $this->analytics->forVehicle($vehicle);
        $compliance = $this->schedules->evaluateNzCompliance($vehicle);
        $evaluatedSchedules = $this->schedules->evaluateSchedules($vehicle);

        $events = $vehicle->serviceEvents()
            ->with(['workshop:id,name,type', 'items', 'attachments'])
            ->get()
            ->map(fn (ServiceEvent $e) => [
                'id' => $e->id,
                'serviced_at' => $e->serviced_at->format('Y-m-d'),
                'odometer_km' => $e->odometer_km,
                'title' => $e->title,
                'category' => $e->category,
                'workshop' => $e->workshop ? [
                    'id' => $e->workshop->id,
                    'name' => $e->workshop->name,
                    'type' => $e->workshop->type,
                ] : null,
                'performed_by' => $e->performed_by,
                'invoice_number' => $e->invoice_number,
                'labour_cost' => $e->labour_cost ? (float) $e->labour_cost : null,
                'parts_cost' => $e->parts_cost ? (float) $e->parts_cost : null,
                'total_cost' => $e->total_cost ? (float) $e->total_cost : null,
                'gst_included' => $e->gst_included,
                'summary' => $e->summary,
                'recommendations' => $e->recommendations,
                'recommendations_resolved' => $e->recommendations_resolved,
                'items' => $e->items->map(fn ($item) => [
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
                'attachments' => $e->attachments->map(fn ($att) => [
                    'id' => $att->id,
                    'category' => $att->category,
                    'original_filename' => $att->original_filename,
                    'mime_type' => $att->mime_type,
                    'is_image' => $att->isImage(),
                    'has_thumbnail' => filled($att->thumbnail_path),
                    'caption' => $att->caption,
                    'size_bytes' => $att->size_bytes,
                ])->all(),
            ]);

        return Inertia::render('Vehicles/Show', [
            'vehicle' => [
                ...$vehicle->toArray(),
                'display_name' => $vehicle->displayName(),
                'has_photo' => filled($vehicle->photo_path),
            ],
            'analytics' => $analytics,
            'compliance' => $compliance,
            'schedules' => $evaluatedSchedules,
            'events' => $events,
            'workshops' => Workshop::query()->orderBy('name')->get(['id', 'name', 'type']),
        ]);
    }

    public function edit(Vehicle $vehicle): Response
    {
        return Inertia::render('Vehicles/Edit', [
            'vehicle' => [
                ...$vehicle->toArray(),
                'display_name' => $vehicle->displayName(),
                'has_photo' => filled($vehicle->photo_path),
            ],
        ]);
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $request->merge([
            'plate' => Vehicle::normalizePlate((string) $request->input('plate', $vehicle->plate)),
        ]);

        $validated = $request->validate([
            'plate' => ['required', 'string', 'max:16', Rule::unique('vehicles', 'plate')->ignore($vehicle->id)],
            'nickname' => ['nullable', 'string', 'max:100'],
            'make' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:100'],
            'submodel' => ['nullable', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'colour' => ['nullable', 'string', 'max:64'],
            'vin' => ['nullable', 'string', 'max:32'],
            'chassis' => ['nullable', 'string', 'max:32'],
            'fuel_type' => ['required', 'string', Rule::in(['petrol', 'diesel', 'hybrid', 'phev', 'ev', 'lpg', 'other'])],
            'engine_cc' => ['nullable', 'integer', 'min:50', 'max:20000'],
            'transmission' => ['nullable', 'string', 'max:48'],
            'body_style' => ['nullable', 'string', 'max:64'],
            'first_registered_nz_at' => ['nullable', 'date'],
            'purchased_at' => ['nullable', 'date'],
            'sold_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
            'wof_expires_at' => ['nullable', 'date'],
            'rego_expires_at' => ['nullable', 'date'],
            'ruc_enabled' => ['sometimes', 'boolean'],
            'ruc_paid_to_km' => ['nullable', 'integer', 'min:0'],
            'ruc_licence_number' => ['nullable', 'string', 'max:64'],
            'specs_json' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'photo' => ['nullable', 'image', 'max:12288'],
        ]);

        if ($request->hasFile('photo')) {
            if ($vehicle->photo_path && Storage::disk('local')->exists($vehicle->photo_path)) {
                Storage::disk('local')->delete($vehicle->photo_path);
            }
            $ext = strtolower($request->file('photo')->getClientOriginalExtension() ?: 'jpg');
            $validated['photo_path'] = $request->file('photo')->storeAs('servicelog/vehicle-photos', Str::uuid().'.'.$ext, 'local');
        }
        unset($validated['photo']);

        $vehicle->update($validated);

        return redirect()->route('vehicles.show', $vehicle)
            ->with('success', 'Vehicle details updated.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        if ($vehicle->photo_path && Storage::disk('local')->exists($vehicle->photo_path)) {
            Storage::disk('local')->delete($vehicle->photo_path);
        }

        $name = $vehicle->displayName();
        $vehicle->delete();

        return redirect()->route('vehicles.index')
            ->with('success', "Removed {$name} from garage.");
    }

    public function photo(Vehicle $vehicle): BinaryFileResponse
    {
        abort_unless($vehicle->photo_path && Storage::disk('local')->exists($vehicle->photo_path), 404);

        return response()->file(Storage::disk('local')->path($vehicle->photo_path), [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function dossier(Request $request, Vehicle $vehicle): Response
    {
        $hideCosts = $request->boolean('hide_costs', false);
        $analytics = $this->analytics->forVehicle($vehicle);
        $compliance = $this->schedules->evaluateNzCompliance($vehicle);

        $events = $vehicle->serviceEvents()
            ->with(['workshop:id,name,type', 'items'])
            ->withCount('attachments')
            ->get()
            ->map(fn (ServiceEvent $e) => [
                'id' => $e->id,
                'serviced_at' => $e->serviced_at->format('Y-m-d'),
                'odometer_km' => $e->odometer_km,
                'title' => $e->title,
                'category' => $e->category,
                'workshop_name' => $e->workshop?->name ?: ($e->performed_by ?: 'DIY / Self'),
                'invoice_number' => $e->invoice_number,
                'total_cost' => $hideCosts ? null : ($e->total_cost ? (float) $e->total_cost : null),
                'summary' => $e->summary,
                'attachments_count' => $e->attachments_count,
                'items' => $e->items->map(fn ($item) => [
                    'item_type' => $item->item_type,
                    'name' => $item->name,
                    'brand' => $item->brand,
                    'specification' => $item->specification,
                    'quantity' => (float) $item->quantity,
                    'unit' => $item->unit,
                    'total_cost' => $hideCosts ? null : ($item->total_cost ? (float) $item->total_cost : null),
                ])->all(),
            ]);

        return Inertia::render('Vehicles/Dossier', [
            'vehicle' => [
                ...$vehicle->toArray(),
                'display_name' => $vehicle->displayName(),
                'has_photo' => filled($vehicle->photo_path),
            ],
            'analytics' => $analytics,
            'compliance' => $compliance,
            'events' => $events,
            'hideCosts' => $hideCosts,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ]);
    }

    public function exportIcs(Vehicle $vehicle): HttpResponse
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//ServiceLog//NZ Vehicle Compliance//EN',
            'CALSCALE:GREGORIAN',
        ];

        $dates = [
            'wof' => ['label' => 'WOF / COF Expiry', 'date' => $vehicle->wof_expires_at],
            'rego' => ['label' => 'NZ Rego Expiry', 'date' => $vehicle->rego_expires_at],
        ];

        foreach ($dates as $key => $info) {
            if (! $info['date']) {
                continue;
            }
            $dt = CarbonImmutable::parse($info['date']->format('Y-m-d'));
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:servicelog-'.$vehicle->id.'-'.$key.'-'.$dt->format('Ymd').'@servicelog';
            $lines[] = 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z');
            $lines[] = 'DTSTART;VALUE=DATE:'.$dt->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:'.$dt->addDay()->format('Ymd');
            $lines[] = 'SUMMARY:'.$vehicle->plate.' — '.$info['label'].' ('.$vehicle->displayName().')';
            $lines[] = 'DESCRIPTION:ServiceLog NZ compliance reminder for '.$vehicle->displayName().' ('.$vehicle->plate.').';
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$vehicle->plate.'-compliance.ics"',
        ]);
    }
}
