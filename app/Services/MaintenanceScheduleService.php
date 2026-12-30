<?php

namespace App\Services;

use App\Models\MaintenanceSchedule;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;

class MaintenanceScheduleService
{
    public function __construct(
        private readonly OdometerAnalyticsService $analytics,
    ) {}

    public function seedDefaultsForVehicle(Vehicle $vehicle): void
    {
        $isEv = $vehicle->fuel_type === 'ev';

        $templates = $isEv
            ? [
                ['name' => 'Cabin Air Filter', 'category' => 'routine_service', 'interval_km' => 20000, 'interval_months' => 24],
                ['name' => 'Tyre Rotation & Balance', 'category' => 'tyres', 'interval_km' => 10000, 'interval_months' => 12],
                ['name' => 'Brake Fluid Flush', 'category' => 'brakes', 'interval_km' => 40000, 'interval_months' => 24],
                ['name' => '12V Auxiliary Battery Check', 'category' => 'battery', 'interval_km' => null, 'interval_months' => 24],
                ['name' => 'Wiper Blades', 'category' => 'routine_service', 'interval_km' => null, 'interval_months' => 12],
            ]
            : [
                ['name' => 'Engine Oil & Filter', 'category' => 'routine_service', 'interval_km' => 10000, 'interval_months' => 12],
                ['name' => 'Air & Cabin Filters', 'category' => 'routine_service', 'interval_km' => 20000, 'interval_months' => 24],
                ['name' => 'Tyre Rotation & Balance', 'category' => 'tyres', 'interval_km' => 10000, 'interval_months' => 12],
                ['name' => 'Brake Fluid Flush', 'category' => 'brakes', 'interval_km' => 40000, 'interval_months' => 24],
                ['name' => 'Coolant Flush', 'category' => 'routine_service', 'interval_km' => 80000, 'interval_months' => 48],
                ['name' => 'Transmission Fluid', 'category' => 'routine_service', 'interval_km' => 60000, 'interval_months' => 48],
            ];

        foreach ($templates as $tpl) {
            $vehicle->maintenanceSchedules()->firstOrCreate(
                ['name' => $tpl['name']],
                [
                    'category' => $tpl['category'],
                    'interval_km' => $tpl['interval_km'],
                    'interval_months' => $tpl['interval_months'],
                    'enabled' => true,
                ],
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function evaluateSchedules(Vehicle $vehicle): array
    {
        $readings = $vehicle->odometerReadings()->orderBy('recorded_at')->orderBy('odometer_km')->get();
        $latestKm = $readings->last()?->odometer_km;
        $kmPerDay = $this->analytics->calculateRollingKmPerDay($readings);
        $today = CarbonImmutable::today();

        return $vehicle->maintenanceSchedules()
            ->where('enabled', true)
            ->get()
            ->map(function (MaintenanceSchedule $schedule) use ($latestKm, $kmPerDay, $today): array {
                $kmDueAt = ($schedule->interval_km && $schedule->last_completed_km !== null)
                    ? $schedule->last_completed_km + $schedule->interval_km
                    : null;

                $kmRemaining = ($kmDueAt !== null && $latestKm !== null)
                    ? $kmDueAt - $latestKm
                    : null;

                $kmPct = ($schedule->interval_km && $schedule->last_completed_km !== null && $latestKm !== null)
                    ? max(0, min(150, (int) round((($latestKm - $schedule->last_completed_km) / $schedule->interval_km) * 100)))
                    : null;

                $dateDueAt = ($schedule->interval_months && $schedule->last_completed_at)
                    ? CarbonImmutable::parse($schedule->last_completed_at->format('Y-m-d'))->addMonths($schedule->interval_months)
                    : null;

                $daysRemaining = $dateDueAt ? (int) $today->diffInDays($dateDueAt, false) : null;

                $timePct = null;
                if ($dateDueAt && $schedule->last_completed_at) {
                    $lastDate = CarbonImmutable::parse($schedule->last_completed_at->format('Y-m-d'));
                    $totalDays = max(1, $lastDate->diffInDays($dateDueAt));
                    $elapsed = max(0, $lastDate->diffInDays($today, false));
                    $timePct = max(0, min(150, (int) round(($elapsed / $totalDays) * 100)));
                }

                // Predicted due date from km pace if available
                $predictedKmDueDate = null;
                if ($kmRemaining !== null && $kmPerDay !== null && $kmPerDay > 0) {
                    $predictedDays = (int) round($kmRemaining / $kmPerDay);
                    $predictedKmDueDate = $today->addDays($predictedDays);
                }

                $effectiveDueDate = match (true) {
                    $dateDueAt && $predictedKmDueDate => $dateDueAt->lessThan($predictedKmDueDate) ? $dateDueAt : $predictedKmDueDate,
                    $dateDueAt !== null => $dateDueAt,
                    $predictedKmDueDate !== null => $predictedKmDueDate,
                    default => null,
                };

                $urgencyPct = max($kmPct ?? 0, $timePct ?? 0);
                $status = match (true) {
                    $kmPct === null && $timePct === null => 'untracked',
                    ($kmRemaining !== null && $kmRemaining <= 0) || ($daysRemaining !== null && $daysRemaining <= 0) => 'overdue',
                    ($kmRemaining !== null && $kmRemaining <= 1500) || ($daysRemaining !== null && $daysRemaining <= 30) || $urgencyPct >= 85 => 'due_soon',
                    default => 'ok',
                };

                return [
                    'id' => $schedule->id,
                    'name' => $schedule->name,
                    'category' => $schedule->category,
                    'interval_km' => $schedule->interval_km,
                    'interval_months' => $schedule->interval_months,
                    'last_completed_at' => $schedule->last_completed_at?->format('Y-m-d'),
                    'last_completed_km' => $schedule->last_completed_km,
                    'km_due_at' => $kmDueAt,
                    'km_remaining' => $kmRemaining,
                    'km_pct' => $kmPct,
                    'date_due_at' => $dateDueAt?->format('Y-m-d'),
                    'days_remaining' => $daysRemaining,
                    'time_pct' => $timePct,
                    'estimated_due_date' => $effectiveDueDate?->format('Y-m-d'),
                    'urgency_pct' => $urgencyPct,
                    'status' => $status,
                    'notes' => $schedule->notes,
                ];
            })
            ->sortByDesc('urgency_pct')
            ->values()
            ->all();
    }

    /**
     * Evaluate NZ WOF, Rego, and RUC compliance health.
     *
     * @return array<string, mixed>
     */
    public function evaluateNzCompliance(Vehicle $vehicle): array
    {
        $readings = $vehicle->odometerReadings()->orderBy('recorded_at')->orderBy('odometer_km')->get();
        $latestKm = $readings->last()?->odometer_km;
        $kmPerDay = $this->analytics->calculateRollingKmPerDay($readings);
        $today = CarbonImmutable::today();

        $wof = $this->dateCompliance($vehicle->wof_expires_at?->format('Y-m-d'), $today);
        $rego = $this->dateCompliance($vehicle->rego_expires_at?->format('Y-m-d'), $today);

        $ruc = [
            'enabled' => (bool) $vehicle->ruc_enabled,
            'paid_to_km' => $vehicle->ruc_paid_to_km,
            'licence_number' => $vehicle->ruc_licence_number,
            'remaining_km' => null,
            'estimated_days_remaining' => null,
            'estimated_runout_date' => null,
            'status' => 'not_applicable',
        ];

        if ($vehicle->ruc_enabled) {
            if ($vehicle->ruc_paid_to_km !== null && $latestKm !== null) {
                $remaining = $vehicle->ruc_paid_to_km - $latestKm;
                $estDays = ($kmPerDay !== null && $kmPerDay > 0) ? (int) round($remaining / $kmPerDay) : null;
                $ruc['remaining_km'] = $remaining;
                $ruc['estimated_days_remaining'] = $estDays;
                $ruc['estimated_runout_date'] = $estDays !== null ? $today->addDays($estDays)->format('Y-m-d') : null;
                $ruc['status'] = match (true) {
                    $remaining <= 0 => 'overdue',
                    $remaining <= 1000 || ($estDays !== null && $estDays <= 30) => 'due_soon',
                    default => 'ok',
                };
            } else {
                $ruc['status'] = 'unknown';
            }
        }

        return [
            'wof' => $wof,
            'rego' => $rego,
            'ruc' => $ruc,
        ];
    }

    /**
     * @return array{expires_at:?string,days_remaining:?int,status:string}
     */
    private function dateCompliance(?string $expiresAt, CarbonImmutable $today): array
    {
        if (! $expiresAt) {
            return ['expires_at' => null, 'days_remaining' => null, 'status' => 'unknown'];
        }

        $date = CarbonImmutable::parse($expiresAt);
        $days = (int) $today->diffInDays($date, false);
        $status = match (true) {
            $days < 0 => 'overdue',
            $days <= 30 => 'due_soon',
            default => 'ok',
        };

        return [
            'expires_at' => $date->format('Y-m-d'),
            'days_remaining' => $days,
            'status' => $status,
        ];
    }
}
