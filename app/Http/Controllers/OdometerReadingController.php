<?php

namespace App\Http\Controllers;

use App\Models\OdometerReading;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OdometerReadingController extends Controller
{
    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $request->validate([
            'recorded_at' => ['required', 'date'],
            'odometer_km' => ['required', 'integer', 'min:0', 'max:5000000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $vehicle->odometerReadings()->create([
            'created_by' => $request->user()?->id,
            'recorded_at' => $validated['recorded_at'],
            'odometer_km' => $validated['odometer_km'],
            'source' => 'manual',
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Odometer reading logged.');
    }

    public function bulkImport(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $request->validate([
            'readings' => ['required', 'array', 'min:1'],
            'readings.*.date' => ['required', 'date'],
            'readings.*.km' => ['required', 'integer', 'min:0', 'max:5000000'],
            'readings.*.source' => ['nullable', 'string', 'max:32'],
            'readings.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $added = 0;
        foreach ($validated['readings'] as $row) {
            $exists = $vehicle->odometerReadings()
                ->whereDate('recorded_at', $row['date'])
                ->where('odometer_km', (int) $row['km'])
                ->exists();

            if (! $exists) {
                $vehicle->odometerReadings()->create([
                    'created_by' => $request->user()?->id,
                    'recorded_at' => $row['date'],
                    'odometer_km' => (int) $row['km'],
                    'source' => $row['source'] ?? 'carjam_import',
                    'notes' => $row['notes'] ?? 'Imported odometer reading',
                ]);
                $added++;
            }
        }

        return back()->with('success', "Imported {$added} odometer reading(s).");
    }

    public function destroy(OdometerReading $reading): RedirectResponse
    {
        if ($reading->service_event_id !== null) {
            return back()->with('error', 'This reading is linked to a service event. Edit the service event to update or clear its odometer value.');
        }

        $reading->delete();

        return back()->with('success', 'Odometer reading removed.');
    }
}
