<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceSchedule;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MaintenanceScheduleController extends Controller
{
    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:48'],
            'interval_km' => ['nullable', 'integer', 'min:500', 'max:500000'],
            'interval_months' => ['nullable', 'integer', 'min:1', 'max:240'],
            'last_completed_at' => ['nullable', 'date'],
            'last_completed_km' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $vehicle->maintenanceSchedules()->create($validated);

        return back()->with('success', 'Maintenance schedule added.');
    }

    public function update(Request $request, MaintenanceSchedule $schedule): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:48'],
            'interval_km' => ['nullable', 'integer', 'min:500', 'max:500000'],
            'interval_months' => ['nullable', 'integer', 'min:1', 'max:240'],
            'last_completed_at' => ['nullable', 'date'],
            'last_completed_km' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'enabled' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $schedule->update($validated);

        return back()->with('success', 'Maintenance schedule updated.');
    }

    public function markCompleted(Request $request, MaintenanceSchedule $schedule): RedirectResponse
    {
        $validated = $request->validate([
            'completed_at' => ['required', 'date'],
            'completed_km' => ['nullable', 'integer', 'min:0', 'max:5000000'],
        ]);

        $schedule->update([
            'last_completed_at' => $validated['completed_at'],
            'last_completed_km' => $validated['completed_km'] ?? $schedule->vehicle->latestOdometer?->odometer_km,
        ]);

        return back()->with('success', "Marked '{$schedule->name}' as completed.");
    }

    public function destroy(MaintenanceSchedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return back()->with('success', 'Maintenance schedule removed.');
    }
}
