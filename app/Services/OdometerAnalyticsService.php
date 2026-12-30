<?php

namespace App\Services;

use App\Models\OdometerReading;
use App\Models\ServiceEvent;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class OdometerAnalyticsService
{
    /**
     * @return array<string, mixed>
     */
    public function forVehicle(Vehicle $vehicle): array
    {
        $readings = $vehicle->odometerReadings()
            ->orderBy('recorded_at')
            ->orderBy('odometer_km')
            ->get();

        $events = $vehicle->serviceEvents()
            ->with(['workshop:id,name,type', 'items'])
            ->orderBy('serviced_at')
            ->get();

        $timeline = $readings->map(fn (OdometerReading $r) => [
            'id' => $r->id,
            'date' => $r->recorded_at->format('Y-m-d'),
            'km' => (int) $r->odometer_km,
            'source' => $r->source,
            'service_event_id' => $r->service_event_id,
            'notes' => $r->notes,
        ])->values()->all();

        $latest = $readings->last();
        $first = $readings->first();

        $avgKmPerDay = $this->calculateRollingKmPerDay($readings);
        $projectedAnnualKm = $avgKmPerDay !== null ? (int) round($avgKmPerDay * 365.25) : null;

        $annualDistance = $this->calculateAnnualDistance($readings);
        $forecast = $this->buildForecastPoints($latest, $avgKmPerDay);

        $totalSpend = (float) $events->sum(fn (ServiceEvent $e) => (float) ($e->total_cost ?? 0));
        $trackedKm = ($first && $latest && $latest->odometer_km > $first->odometer_km)
            ? (int) ($latest->odometer_km - $first->odometer_km)
            : 0;

        $costPerKm = ($trackedKm >= 100 && $totalSpend > 0)
            ? round($totalSpend / $trackedKm, 3)
            : null;

        $spendByYear = $this->calculateSpendByYear($events);
        $spendByCategory = $this->calculateSpendByCategory($events);
        $spendByWorkshop = $this->calculateSpendByWorkshop($events);

        return [
            'latest_km' => $latest?->odometer_km,
            'latest_date' => $latest?->recorded_at->format('Y-m-d'),
            'first_km' => $first?->odometer_km,
            'first_date' => $first?->recorded_at->format('Y-m-d'),
            'tracked_km' => $trackedKm,
            'avg_km_per_day' => $avgKmPerDay !== null ? round($avgKmPerDay, 1) : null,
            'avg_km_per_month' => $avgKmPerDay !== null ? (int) round($avgKmPerDay * 30.4375) : null,
            'projected_annual_km' => $projectedAnnualKm,
            'total_spend' => round($totalSpend, 2),
            'service_count' => $events->count(),
            'cost_per_km' => $costPerKm,
            'timeline' => $timeline,
            'forecast' => $forecast,
            'annual_distance' => $annualDistance,
            'spend_by_year' => $spendByYear,
            'spend_by_category' => $spendByCategory,
            'spend_by_workshop' => $spendByWorkshop,
        ];
    }

    /**
     * @param  Collection<int, OdometerReading>  $readings
     */
    public function calculateRollingKmPerDay(Collection $readings): ?float
    {
        if ($readings->count() < 2) {
            return null;
        }

        $latest = $readings->last();
        $cutoff = $latest->recorded_at->subDays(548); // ~18 months window for stable pace

        $anchor = $readings->first(fn (OdometerReading $r) => $r->recorded_at->greaterThanOrEqualTo($cutoff));
        if (! $anchor || $anchor->id === $latest->id) {
            $anchor = $readings->first();
        }

        $days = max(0, $anchor->recorded_at->diffInDays($latest->recorded_at));
        $deltaKm = $latest->odometer_km - $anchor->odometer_km;

        if ($days < 14 || $deltaKm <= 0) {
            // Fall back to full span if recent points are too close together
            $first = $readings->first();
            $fullDays = max(0, $first->recorded_at->diffInDays($latest->recorded_at));
            $fullDelta = $latest->odometer_km - $first->odometer_km;

            return ($fullDays >= 7 && $fullDelta > 0) ? ($fullDelta / $fullDays) : null;
        }

        return $deltaKm / $days;
    }

    /**
     * Distribute odometer deltas proportionally across calendar years.
     *
     * @param  Collection<int, OdometerReading>  $readings
     * @return list<array{year:string,km:int}>
     */
    private function calculateAnnualDistance(Collection $readings): array
    {
        if ($readings->count() < 2) {
            return [];
        }

        $byYear = [];
        $list = $readings->values();

        for ($i = 1; $i < $list->count(); $i++) {
            $prev = $list[$i - 1];
            $curr = $list[$i];
            $deltaKm = $curr->odometer_km - $prev->odometer_km;
            if ($deltaKm <= 0) {
                continue;
            }

            $start = CarbonImmutable::parse($prev->recorded_at->format('Y-m-d'));
            $end = CarbonImmutable::parse($curr->recorded_at->format('Y-m-d'));
            $totalDays = max(1, $start->diffInDays($end));

            if ($start->year === $end->year) {
                $y = (string) $start->year;
                $byYear[$y] = ($byYear[$y] ?? 0.0) + $deltaKm;

                continue;
            }

            $cursor = $start;
            while ($cursor->year <= $end->year) {
                $yearEnd = CarbonImmutable::create($cursor->year, 12, 31);
                $segmentEnd = $end->lessThan($yearEnd) ? $end : $yearEnd;
                $segmentDays = max(0, $cursor->diffInDays($segmentEnd));
                if ($cursor->equalTo($segmentEnd) && $cursor->equalTo($end)) {
                    $segmentDays = 0;
                }
                $share = ($segmentDays / $totalDays) * $deltaKm;
                $y = (string) $cursor->year;
                $byYear[$y] = ($byYear[$y] ?? 0.0) + $share;

                $cursor = CarbonImmutable::create($cursor->year + 1, 1, 1);
            }
        }

        ksort($byYear);

        $result = [];
        foreach ($byYear as $year => $km) {
            $rounded = (int) round($km);
            if ($rounded > 0) {
                $result[] = ['year' => (string) $year, 'km' => $rounded];
            }
        }

        return $result;
    }

    /**
     * @return list<array{date:string,km:int}>
     */
    private function buildForecastPoints(?OdometerReading $latest, ?float $avgKmPerDay): array
    {
        if (! $latest || $avgKmPerDay === null || $avgKmPerDay <= 0) {
            return [];
        }

        $startDate = CarbonImmutable::parse($latest->recorded_at->format('Y-m-d'));
        $points = [
            ['date' => $startDate->format('Y-m-d'), 'km' => (int) $latest->odometer_km],
        ];

        foreach ([90, 180, 270, 365] as $days) {
            $points[] = [
                'date' => $startDate->addDays($days)->format('Y-m-d'),
                'km' => (int) round($latest->odometer_km + ($avgKmPerDay * $days)),
            ];
        }

        return $points;
    }

    /**
     * @param  Collection<int, ServiceEvent>  $events
     * @return list<array{year:string,parts:float,consumables:float,labour:float,other:float,total:float}>
     */
    private function calculateSpendByYear(Collection $events): array
    {
        $grouped = [];

        foreach ($events as $event) {
            $year = $event->serviced_at->format('Y');
            if (! isset($grouped[$year])) {
                $grouped[$year] = [
                    'year' => $year,
                    'parts' => 0.0,
                    'consumables' => 0.0,
                    'labour' => 0.0,
                    'other' => 0.0,
                    'total' => 0.0,
                ];
            }

            $eventTotal = (float) ($event->total_cost ?? 0);
            $parts = 0.0;
            $consumables = 0.0;
            $labour = (float) ($event->labour_cost ?? 0);
            $other = 0.0;

            if ($event->items->isNotEmpty()) {
                $itemLabour = 0.0;
                foreach ($event->items as $item) {
                    $cost = (float) ($item->total_cost ?? 0);
                    match ($item->item_type) {
                        'part' => $parts += $cost,
                        'consumable' => $consumables += $cost,
                        'labour' => $itemLabour += $cost,
                        default => $other += $cost,
                    };
                }
                if ($labour <= 0 && $itemLabour > 0) {
                    $labour = $itemLabour;
                }
            } else {
                $parts = (float) ($event->parts_cost ?? 0);
            }

            $allocated = $parts + $consumables + $labour + $other;
            if ($eventTotal > $allocated) {
                $other += ($eventTotal - $allocated);
            }
            $effectiveTotal = max($eventTotal, $allocated);

            $grouped[$year]['parts'] += $parts;
            $grouped[$year]['consumables'] += $consumables;
            $grouped[$year]['labour'] += $labour;
            $grouped[$year]['other'] += $other;
            $grouped[$year]['total'] += $effectiveTotal;
        }

        ksort($grouped);

        return array_values(array_map(fn (array $row) => [
            'year' => $row['year'],
            'parts' => round($row['parts'], 2),
            'consumables' => round($row['consumables'], 2),
            'labour' => round($row['labour'], 2),
            'other' => round($row['other'], 2),
            'total' => round($row['total'], 2),
        ], $grouped));
    }

    /**
     * @param  Collection<int, ServiceEvent>  $events
     * @return list<array{category:string,label:string,total:float,count:int}>
     */
    private function calculateSpendByCategory(Collection $events): array
    {
        $labels = [
            'routine_service' => 'Routine Service',
            'repair' => 'Repairs',
            'wof_cof' => 'WOF / COF',
            'tyres' => 'Tyres & Alignment',
            'brakes' => 'Brakes',
            'battery' => 'Battery & Electrical',
            'diagnostics' => 'Diagnostics',
            'body_glass' => 'Body & Glass',
            'compliance' => 'Compliance / RUC / Rego',
            'other' => 'Other',
        ];

        $buckets = [];
        foreach ($events as $event) {
            $cat = $event->category ?: 'other';
            if (! isset($buckets[$cat])) {
                $buckets[$cat] = [
                    'category' => $cat,
                    'label' => $labels[$cat] ?? ucfirst(str_replace('_', ' ', $cat)),
                    'total' => 0.0,
                    'count' => 0,
                ];
            }
            $buckets[$cat]['total'] += (float) ($event->total_cost ?? 0);
            $buckets[$cat]['count']++;
        }

        usort($buckets, fn ($a, $b) => $b['total'] <=> $a['total']);

        return array_map(fn ($row) => [
            ...$row,
            'total' => round($row['total'], 2),
        ], array_values($buckets));
    }

    /**
     * @param  Collection<int, ServiceEvent>  $events
     * @return list<array{workshop:string,total:float,count:int}>
     */
    private function calculateSpendByWorkshop(Collection $events): array
    {
        $buckets = [];
        foreach ($events as $event) {
            $name = $event->workshop?->name ?: ($event->performed_by ?: 'Unspecified');
            if (! isset($buckets[$name])) {
                $buckets[$name] = ['workshop' => $name, 'total' => 0.0, 'count' => 0];
            }
            $buckets[$name]['total'] += (float) ($event->total_cost ?? 0);
            $buckets[$name]['count']++;
        }

        usort($buckets, fn ($a, $b) => $b['total'] <=> $a['total']);

        return array_map(fn ($row) => [
            ...$row,
            'total' => round($row['total'], 2),
        ], array_values($buckets));
    }
}
