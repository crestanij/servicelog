<?php

namespace App\Http\Controllers;

use App\Models\Workshop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class WorkshopController extends Controller
{
    public function index(): Response
    {
        $workshops = Workshop::query()
            ->withCount('serviceEvents')
            ->withSum('serviceEvents', 'total_cost')
            ->orderBy('name')
            ->get()
            ->map(fn (Workshop $w) => [
                'id' => $w->id,
                'name' => $w->name,
                'type' => $w->type,
                'phone' => $w->phone,
                'email' => $w->email,
                'address' => $w->address,
                'website' => $w->website,
                'notes' => $w->notes,
                'service_events_count' => $w->service_events_count,
                'total_spend' => round((float) ($w->service_events_sum_total_cost ?? 0), 2),
            ]);

        return Inertia::render('Workshops/Index', [
            'workshops' => $workshops,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', Rule::in(['garage', 'dealership', 'tyre_shop', 'testing_station', 'diy', 'mobile', 'other'])],
            'phone' => ['nullable', 'string', 'max:48'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        Workshop::query()->create($validated);

        return back()->with('success', 'Workshop saved.');
    }

    public function update(Request $request, Workshop $workshop): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', Rule::in(['garage', 'dealership', 'tyre_shop', 'testing_station', 'diy', 'mobile', 'other'])],
            'phone' => ['nullable', 'string', 'max:48'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $workshop->update($validated);

        return back()->with('success', 'Workshop updated.');
    }

    public function destroy(Workshop $workshop): RedirectResponse
    {
        $workshop->delete();

        return back()->with('success', 'Workshop deleted.');
    }
}
