<?php

namespace App\Http\Controllers;

use App\Models\ServiceEvent;
use App\Models\ServiceIngestion;
use App\Models\Vehicle;
use App\Services\MaintenanceScheduleService;
use App\Services\OdometerAnalyticsService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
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
            ->get();

        $fleetCards = [];
        $complianceAlerts = [];
        $upcomingMaintenance = [];
        $fleetComparison = [];
        $totalLifetimeSpend = 0.0;
        $totalAnnualKm = 0;

        foreach ($vehicles as $vehicle) {
            $stats = $this->analytics->forVehicle($vehicle);
            $compliance = $this->schedules->evaluateNzCompliance($vehicle);
            $evaluatedSchedules = $this->schedules->evaluateSchedules($vehicle);

            $totalLifetimeSpend += (float) $stats['total_spend'];
            if ($stats['projected_annual_km']) {
                $totalAnnualKm += (int) $stats['projected_annual_km'];
            }

            $fleetCards[] = [
                'id' => $vehicle->id,
                'plate' => $vehicle->plate,
                'display_name' => $vehicle->displayName(),
                'year' => $vehicle->year,
                'make' => $vehicle->make,
                'model' => $vehicle->model,
                'fuel_type' => $vehicle->fuel_type,
                'is_active' => $vehicle->is_active,
                'has_photo' => filled($vehicle->photo_path),
                'latest_km' => $stats['latest_km'],
                'latest_date' => $stats['latest_date'],
                'projected_annual_km' => $stats['projected_annual_km'],
                'total_spend' => $stats['total_spend'],
                'cost_per_km' => $stats['cost_per_km'],
                'service_count' => $vehicle->service_events_count,
                'compliance' => $compliance,
            ];

            if ($vehicle->is_active) {
                $fleetComparison[] = [
                    'plate' => $vehicle->plate,
                    'name' => $vehicle->displayName(),
                    'annual_km' => $stats['projected_annual_km'] ?? 0,
                    'total_spend' => $stats['total_spend'],
                    'cost_per_km' => $stats['cost_per_km'] ?? 0,
                ];

                foreach (['wof' => 'WOF / COF', 'rego' => 'Rego'] as $key => $label) {
                    $status = $compliance[$key]['status'];
                    if (in_array($status, ['overdue', 'due_soon'], true)) {
                        $complianceAlerts[] = [
                            'vehicle_id' => $vehicle->id,
                            'plate' => $vehicle->plate,
                            'vehicle_name' => $vehicle->displayName(),
                            'type' => $label,
                            'status' => $status,
                            'detail' => $compliance[$key]['days_remaining'] < 0
                                ? abs((int) $compliance[$key]['days_remaining']).' days overdue'
                                : $compliance[$key]['days_remaining'].' days remaining',
                            'due_date' => $compliance[$key]['expires_at'],
                        ];
                    }
                }

                if ($compliance['ruc']['enabled'] && in_array($compliance['ruc']['status'], ['overdue', 'due_soon'], true)) {
                    $complianceAlerts[] = [
                        'vehicle_id' => $vehicle->id,
                        'plate' => $vehicle->plate,
                        'vehicle_name' => $vehicle->displayName(),
                        'type' => 'RUC',
                        'status' => $compliance['ruc']['status'],
                        'detail' => $compliance['ruc']['remaining_km'] <= 0
                            ? number_format(abs((int) $compliance['ruc']['remaining_km'])).' km overdue'
                            : number_format((int) $compliance['ruc']['remaining_km']).' km remaining',
                        'due_date' => $compliance['ruc']['estimated_runout_date'],
                    ];
                }

                foreach ($evaluatedSchedules as $item) {
                    if (in_array($item['status'], ['overdue', 'due_soon'], true)) {
                        $upcomingMaintenance[] = [
                            ...$item,
                            'vehicle_id' => $vehicle->id,
                            'plate' => $vehicle->plate,
                            'vehicle_name' => $vehicle->displayName(),
                        ];
                    }
                }
            }
        }

        usort($upcomingMaintenance, fn ($a, $b) => $b['urgency_pct'] <=> $a['urgency_pct']);

        $recentEvents = ServiceEvent::query()
            ->with(['vehicle:id,plate,make,model,year,nickname', 'workshop:id,name,type'])
            ->withCount(['items', 'attachments'])
            ->orderByDesc('serviced_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn (ServiceEvent $e) => [
                'id' => $e->id,
                'vehicle_id' => $e->vehicle_id,
                'vehicle_plate' => $e->vehicle?->plate,
                'vehicle_name' => $e->vehicle?->displayName(),
                'serviced_at' => $e->serviced_at->format('Y-m-d'),
                'odometer_km' => $e->odometer_km,
                'title' => $e->title,
                'category' => $e->category,
                'workshop_name' => $e->workshop?->name ?: ($e->performed_by ?: '—'),
                'total_cost' => $e->total_cost ? (float) $e->total_cost : null,
                'items_count' => $e->items_count,
                'attachments_count' => $e->attachments_count,
            ]);

        $openRecommendations = ServiceEvent::query()
            ->with('vehicle:id,plate,make,model,year,nickname')
            ->whereNotNull('recommendations')
            ->where('recommendations', '!=', '')
            ->where('recommendations_resolved', false)
            ->orderByDesc('serviced_at')
            ->limit(6)
            ->get()
            ->map(fn (ServiceEvent $e) => [
                'id' => $e->id,
                'vehicle_id' => $e->vehicle_id,
                'plate' => $e->vehicle?->plate,
                'vehicle_name' => $e->vehicle?->displayName(),
                'serviced_at' => $e->serviced_at->format('Y-m-d'),
                'recommendations' => $e->recommendations,
            ]);

        $pendingIngestions = ServiceIngestion::query()
            ->whereIn('status', ['pending', 'processing', 'ready_for_review'])
            ->count();

        return Inertia::render('Dashboard', [
            'summary' => [
                'vehicle_count' => $vehicles->count(),
                'active_vehicle_count' => $vehicles->where('is_active', true)->count(),
                'total_lifetime_spend' => round($totalLifetimeSpend, 2),
                'total_projected_annual_km' => $totalAnnualKm,
                'pending_ingestions' => $pendingIngestions,
            ],
            'vehicles' => $fleetCards,
            'complianceAlerts' => $complianceAlerts,
            'upcomingMaintenance' => array_slice($upcomingMaintenance, 0, 8),
            'recentEvents' => $recentEvents,
            'openRecommendations' => $openRecommendations,
            'fleetComparison' => $fleetComparison,
        ]);
    }
}
