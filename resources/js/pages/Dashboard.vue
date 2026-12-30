<script setup lang="ts">
import EChart from '@/components/EChart.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatKm, formatNzDate, formatNzd } from '@/lib/utils';
import { SERVICE_CATEGORIES, type EvaluatedSchedule, type VehicleSummary } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    Calendar,
    Camera,
    Car,
    CheckCircle2,
    Clock,
    DollarSign,
    FileText,
    Gauge,
    Paperclip,
    Plus,
    ShieldAlert,
    ShieldCheck,
    Wrench,
} from '@lucide/vue';
import { index as ingestionsIndex } from '@routes/ingestions';
import { show as serviceEventShow, toggleRecommendation } from '@routes/service-events';
import { create as vehiclesCreate, index as vehiclesIndex, photo as vehiclesPhoto, show as vehiclesShow } from '@routes/vehicles';
import type { EChartsCoreOption } from 'echarts/core';
import { computed, ref } from 'vue';

interface DashboardSummary {
    vehicle_count: number;
    active_vehicle_count: number;
    total_lifetime_spend: number;
    total_projected_annual_km: number;
    pending_ingestions: number;
}

interface ComplianceAlert {
    vehicle_id: number;
    plate: string;
    vehicle_name: string;
    type: string;
    status: 'overdue' | 'due_soon';
    detail: string;
    due_date: string | null;
}

interface RecentEvent {
    id: number;
    vehicle_id: number;
    vehicle_plate: string | null;
    vehicle_name: string | null;
    serviced_at: string;
    odometer_km: number | null;
    title: string;
    category: string;
    workshop_name: string;
    total_cost: number | null;
    items_count: number;
    attachments_count: number;
}

interface OpenRecommendation {
    id: number;
    vehicle_id: number;
    plate: string | null;
    vehicle_name: string | null;
    serviced_at: string;
    recommendations: string;
}

interface FleetComparisonItem {
    plate: string;
    name: string;
    annual_km: number;
    total_spend: number;
    cost_per_km: number;
}

const props = defineProps<{
    summary: DashboardSummary;
    vehicles: VehicleSummary[];
    complianceAlerts: ComplianceAlert[];
    upcomingMaintenance: EvaluatedSchedule[];
    recentEvents: RecentEvent[];
    openRecommendations: OpenRecommendation[];
    fleetComparison: FleetComparisonItem[];
}>();

const resolvingId = ref<number | null>(null);

const categoryLabelMap = new Map<string, string>(
    SERVICE_CATEGORIES.map((c) => [c.value, c.label]),
);

function getCategoryLabel(category: string): string {
    return categoryLabelMap.get(category) ?? category;
}

function complianceBadgeVariant(status: string): 'destructive' | 'warning' | 'success' | 'secondary' {
    if (status === 'overdue') return 'destructive';
    if (status === 'due_soon') return 'warning';
    if (status === 'ok') return 'success';
    return 'secondary';
}

function compliancePillLabel(label: string, status: string, detail?: string | null): string {
    if (status === 'overdue') return `${label}: Overdue`;
    if (status === 'due_soon') return detail ? `${label}: ${detail}` : `${label}: Due soon`;
    if (status === 'ok') return `${label}: OK`;
    return `${label}: —`;
}

function scheduleProgressWidth(pct: number): string {
    const clamped = Math.max(4, Math.min(100, Math.round(pct)));
    return `${clamped}%`;
}

function resolveRecommendation(eventId: number) {
    resolvingId.value = eventId;
    router.patch(
        toggleRecommendation.url(eventId),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                resolvingId.value = null;
            },
        },
    );
}

const fleetChartOption = computed<EChartsCoreOption>(() => {
    const labels = props.fleetComparison.map((v) => v.plate);
    const annualKm = props.fleetComparison.map((v) => v.annual_km);
    const totalSpend = props.fleetComparison.map((v) => v.total_spend);

    return {
        tooltip: {
            trigger: 'axis',
            axisPointer: { type: 'shadow' },
            formatter: (params: unknown) => {
                const list = Array.isArray(params) ? params : [];
                if (list.length === 0) return '';
                const first = list[0] as { dataIndex?: number; axisValue?: string };
                const idx = typeof first.dataIndex === 'number' ? first.dataIndex : -1;
                const item = idx >= 0 ? props.fleetComparison[idx] : undefined;
                const header = item ? `${item.plate} — ${item.name}` : (first.axisValue ?? '');
                const lines = [
                    `<div style="font-weight:600;margin-bottom:4px">${header}</div>`,
                    `<div>Projected Annual: <strong>${formatKm(item?.annual_km ?? 0)}</strong></div>`,
                    `<div>Lifetime Spend: <strong>${formatNzd(item?.total_spend ?? 0)}</strong></div>`,
                ];
                if (item && item.cost_per_km > 0) {
                    lines.push(`<div>Running Cost: <strong>${formatNzd(item.cost_per_km)}/km</strong></div>`);
                }
                return lines.join('');
            },
        },
        legend: {
            bottom: 0,
            textStyle: { fontSize: 12 },
        },
        grid: {
            top: 24,
            left: 12,
            right: 12,
            bottom: 36,
            containLabel: true,
        },
        xAxis: {
            type: 'category',
            data: labels,
            axisLabel: {
                fontWeight: 600,
                interval: 0,
            },
        },
        yAxis: [
            {
                type: 'value',
                name: 'km / yr',
                axisLabel: {
                    formatter: (val: number) => (val >= 1000 ? `${Math.round(val / 1000)}k` : `${val}`),
                },
            },
            {
                type: 'value',
                name: 'NZD',
                axisLabel: {
                    formatter: (val: number) => `$${val >= 1000 ? `${(val / 1000).toFixed(1)}k` : val}`,
                },
            },
        ],
        series: [
            {
                name: 'Projected Annual km',
                type: 'bar',
                yAxisIndex: 0,
                data: annualKm,
                itemStyle: { color: '#10b981', borderRadius: [4, 4, 0, 0] },
                barMaxWidth: 36,
            },
            {
                name: 'Lifetime Spend (NZD)',
                type: 'bar',
                yAxisIndex: 1,
                data: totalSpend,
                itemStyle: { color: '#3b82f6', borderRadius: [4, 4, 0, 0] },
                barMaxWidth: 36,
            },
        ],
    };
});
</script>

<template>
    <Head title="Dashboard" />
    <AppLayout title="Dashboard">
        <!-- Header & Quick Actions -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight">Fleet Dashboard</h1>
                <p class="text-sm text-muted-foreground">
                    NZ compliance status, maintenance forecasts, and recent garage activity.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Link :href="vehiclesCreate.url()">
                    <Button>
                        <Plus class="size-4" />
                        Add Vehicle
                    </Button>
                </Link>
                <Link :href="ingestionsIndex.url()">
                    <Button variant="outline">
                        <Camera class="size-4" />
                        Scan Invoice / Logbook
                    </Button>
                </Link>
            </div>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Card class="p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted-foreground">Active Vehicles</span>
                    <Car class="size-4 text-emerald-600 dark:text-emerald-400" />
                </div>
                <p class="mt-2 text-2xl font-semibold tracking-tight">
                    {{ summary.active_vehicle_count }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ summary.vehicle_count }} total in garage
                </p>
            </Card>

            <Card class="p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted-foreground">Projected Annual Distance</span>
                    <Gauge class="size-4 text-emerald-600 dark:text-emerald-400" />
                </div>
                <p class="mt-2 text-2xl font-semibold tracking-tight">
                    {{ formatKm(summary.total_projected_annual_km) }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Combined fleet estimate
                </p>
            </Card>

            <Card class="p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-muted-foreground">Total Lifetime Spend</span>
                    <DollarSign class="size-4 text-emerald-600 dark:text-emerald-400" />
                </div>
                <p class="mt-2 text-2xl font-semibold tracking-tight">
                    {{ formatNzd(summary.total_lifetime_spend) }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Logged services &amp; repairs (NZD)
                </p>
            </Card>

            <Link :href="ingestionsIndex.url()" class="block min-w-0">
                <Card class="h-full p-4 transition-colors hover:border-emerald-500/50">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-muted-foreground">Pending Scans</span>
                        <Camera
                            :class="[
                                'size-4',
                                summary.pending_ingestions > 0
                                    ? 'text-amber-600 dark:text-amber-400'
                                    : 'text-emerald-600 dark:text-emerald-400',
                            ]"
                        />
                    </div>
                    <p class="mt-2 text-2xl font-semibold tracking-tight">
                        {{ summary.pending_ingestions }}
                    </p>
                    <p class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                        Review scan queue
                        <ArrowRight class="size-3.5" />
                    </p>
                </Card>
            </Link>
        </div>

        <!-- NZ Compliance Alerts & Upcoming Maintenance -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- NZ Compliance Alerts -->
            <Card class="flex min-w-0 flex-col p-5">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <ShieldAlert
                            v-if="complianceAlerts.length > 0"
                            class="size-5 shrink-0 text-amber-600 dark:text-amber-400"
                        />
                        <ShieldCheck v-else class="size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <h2 class="truncate text-base font-semibold">NZ Compliance Alerts</h2>
                    </div>
                    <Badge v-if="complianceAlerts.length > 0" variant="warning">
                        {{ complianceAlerts.length }} attention
                    </Badge>
                    <Badge v-else variant="success">All clear</Badge>
                </div>

                <div v-if="complianceAlerts.length === 0" class="flex flex-1 flex-col items-center justify-center rounded-lg border border-dashed border-border py-8 text-center">
                    <ShieldCheck class="mb-2 size-8 text-emerald-600/70 dark:text-emerald-400/70" />
                    <p class="text-sm font-medium">No WOF, Rego, or RUC alerts</p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        All active vehicles with recorded dates are currently up to date.
                    </p>
                </div>

                <div v-else class="space-y-2.5">
                    <Link
                        v-for="alert in complianceAlerts"
                        :key="`${alert.vehicle_id}-${alert.type}`"
                        :href="vehiclesShow.url(alert.vehicle_id)"
                        class="flex min-h-14 items-center justify-between gap-3 rounded-lg border border-border bg-background/60 p-3 transition-colors hover:border-emerald-500/40 hover:bg-accent/40"
                    >
                        <div class="min-w-0 space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs font-bold tracking-wider">
                                    {{ alert.plate }}
                                </span>
                                <span class="truncate text-sm font-medium">{{ alert.vehicle_name }}</span>
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ alert.type }} · {{ alert.detail }}
                                <span v-if="alert.due_date"> · {{ formatNzDate(alert.due_date) }}</span>
                            </p>
                        </div>
                        <Badge :variant="complianceBadgeVariant(alert.status)" class="shrink-0">
                            {{ alert.status === 'overdue' ? 'Overdue' : 'Due soon' }}
                        </Badge>
                    </Link>
                </div>
            </Card>

            <!-- Upcoming Maintenance Schedules -->
            <Card class="flex min-w-0 flex-col p-5">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <Clock class="size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <h2 class="truncate text-base font-semibold">Upcoming Maintenance</h2>
                    </div>
                    <Badge v-if="upcomingMaintenance.length > 0" variant="secondary">
                        {{ upcomingMaintenance.length }} due
                    </Badge>
                </div>

                <div v-if="upcomingMaintenance.length === 0" class="flex flex-1 flex-col items-center justify-center rounded-lg border border-dashed border-border py-8 text-center">
                    <Wrench class="mb-2 size-8 text-muted-foreground/60" />
                    <p class="text-sm font-medium">No maintenance due soon</p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Configure service intervals on each vehicle to track upcoming maintenance.
                    </p>
                </div>

                <div v-else class="space-y-3">
                    <Link
                        v-for="item in upcomingMaintenance"
                        :key="item.id"
                        :href="vehiclesShow.url(item.vehicle_id ?? 0)"
                        class="block rounded-lg border border-border bg-background/60 p-3 transition-colors hover:border-emerald-500/40 hover:bg-accent/40"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span
                                        v-if="item.plate"
                                        class="rounded bg-muted px-1.5 py-0.5 font-mono text-[11px] font-bold tracking-wider"
                                    >
                                        {{ item.plate }}
                                    </span>
                                    <span class="truncate text-sm font-medium">{{ item.name }}</span>
                                </div>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    <span v-if="item.km_remaining !== null">
                                        {{
                                            item.km_remaining <= 0
                                                ? `${formatKm(Math.abs(item.km_remaining))} overdue`
                                                : `${formatKm(item.km_remaining)} left`
                                        }}
                                    </span>
                                    <span v-if="item.km_remaining !== null && item.estimated_due_date"> · </span>
                                    <span v-if="item.estimated_due_date">
                                        Est. {{ formatNzDate(item.estimated_due_date) }}
                                    </span>
                                </p>
                            </div>
                            <Badge :variant="complianceBadgeVariant(item.status)" class="shrink-0">
                                {{ item.status === 'overdue' ? 'Overdue' : `${Math.round(item.urgency_pct)}%` }}
                            </Badge>
                        </div>
                        <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-muted">
                            <div
                                :class="[
                                    'h-full rounded-full transition-all',
                                    item.status === 'overdue'
                                        ? 'bg-destructive'
                                        : item.status === 'due_soon'
                                          ? 'bg-amber-500'
                                          : 'bg-emerald-500',
                                ]"
                                :style="{ width: scheduleProgressWidth(item.urgency_pct) }"
                            />
                        </div>
                    </Link>
                </div>
            </Card>
        </div>

        <!-- Fleet Comparison Chart -->
        <Card v-if="fleetComparison.length > 0" class="min-w-0 p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div class="min-w-0">
                    <h2 class="text-base font-semibold">Fleet Distance &amp; Spend Comparison</h2>
                    <p class="text-xs text-muted-foreground">
                        Projected annual kilometres alongside total lifetime maintenance spend per active vehicle.
                    </p>
                </div>
            </div>
            <EChart :option="fleetChartOption" height="290px" />
        </Card>

        <!-- Vehicle Garage Grid -->
        <section class="space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-semibold tracking-tight">Garage</h2>
                <Link
                    :href="vehiclesIndex.url()"
                    class="inline-flex min-h-11 items-center gap-1 text-sm font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                >
                    View all vehicles
                    <ArrowRight class="size-4" />
                </Link>
            </div>

            <Card v-if="vehicles.length === 0" class="flex flex-col items-center justify-center p-10 text-center">
                <Car class="mb-3 size-10 text-muted-foreground/60" />
                <h3 class="text-base font-semibold">Your garage is empty</h3>
                <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                    Add your first vehicle by NZ plate to start tracking WOF, Rego, RUC, odometer analytics, and service history.
                </p>
                <Link :href="vehiclesCreate.url()" class="mt-4">
                    <Button>
                        <Plus class="size-4" />
                        Add your first vehicle
                    </Button>
                </Link>
            </Card>

            <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="vehicle in vehicles"
                    :key="vehicle.id"
                    :href="vehiclesShow.url(vehicle.id)"
                    class="group block min-w-0"
                >
                    <Card
                        :class="[
                            'flex h-full flex-col overflow-hidden transition-colors group-hover:border-emerald-500/50',
                            !vehicle.is_active && 'opacity-70',
                        ]"
                    >
                        <div class="relative aspect-[16/9] w-full overflow-hidden bg-muted">
                            <img
                                v-if="vehicle.has_photo"
                                :src="vehiclesPhoto.url(vehicle.id)"
                                :alt="vehicle.display_name"
                                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]"
                                loading="lazy"
                            />
                            <div v-else class="flex h-full w-full items-center justify-center text-muted-foreground/40">
                                <Car class="size-12" />
                            </div>
                            <div class="absolute left-3 top-3 flex items-center gap-1.5">
                                <span
                                    class="rounded-md border border-border bg-background/95 px-2 py-0.5 font-mono text-xs font-bold tracking-widest text-foreground shadow-xs backdrop-blur-xs"
                                >
                                    {{ vehicle.plate }}
                                </span>
                                <Badge v-if="!vehicle.is_active" variant="secondary">Archived</Badge>
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col justify-between gap-3 p-4">
                            <div class="min-w-0">
                                <h3 class="truncate text-base font-semibold group-hover:text-emerald-600 dark:group-hover:text-emerald-400">
                                    {{ vehicle.display_name }}
                                </h3>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    {{ formatKm(vehicle.latest_km) }}
                                    <span v-if="vehicle.service_count"> · {{ vehicle.service_count }} services</span>
                                    <span v-if="vehicle.total_spend > 0"> · {{ formatNzd(vehicle.total_spend) }}</span>
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-1.5">
                                <Badge :variant="complianceBadgeVariant(vehicle.compliance.wof.status)">
                                    {{
                                        compliancePillLabel(
                                            'WOF',
                                            vehicle.compliance.wof.status,
                                            vehicle.compliance.wof.days_remaining !== null
                                                ? `${vehicle.compliance.wof.days_remaining}d`
                                                : null,
                                        )
                                    }}
                                </Badge>
                                <Badge :variant="complianceBadgeVariant(vehicle.compliance.rego.status)">
                                    {{
                                        compliancePillLabel(
                                            'Rego',
                                            vehicle.compliance.rego.status,
                                            vehicle.compliance.rego.days_remaining !== null
                                                ? `${vehicle.compliance.rego.days_remaining}d`
                                                : null,
                                        )
                                    }}
                                </Badge>
                                <Badge
                                    v-if="vehicle.compliance.ruc.enabled"
                                    :variant="complianceBadgeVariant(vehicle.compliance.ruc.status)"
                                >
                                    {{
                                        compliancePillLabel(
                                            'RUC',
                                            vehicle.compliance.ruc.status,
                                            vehicle.compliance.ruc.remaining_km !== null
                                                ? formatKm(vehicle.compliance.ruc.remaining_km)
                                                : null,
                                        )
                                    }}
                                </Badge>
                            </div>
                        </div>
                    </Card>
                </Link>
            </div>
        </section>

        <!-- Recent Service Activity & Open Mechanic Advisories -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <!-- Recent Service Activity -->
            <Card class="min-w-0 p-5 lg:col-span-2">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <FileText class="size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <h2 class="truncate text-base font-semibold">Recent Service Activity</h2>
                    </div>
                </div>

                <div v-if="recentEvents.length === 0" class="rounded-lg border border-dashed border-border py-8 text-center">
                    <p class="text-sm font-medium">No service events recorded yet</p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Log a manual service on a vehicle or scan a workshop invoice to populate your logbook.
                    </p>
                </div>

                <div v-else class="divide-y divide-border">
                    <Link
                        v-for="ev in recentEvents"
                        :key="ev.id"
                        :href="serviceEventShow.url(ev.id)"
                        class="flex min-h-14 flex-col gap-1.5 py-3 transition-colors first:pt-0 last:pb-0 hover:text-emerald-600 sm:flex-row sm:items-center sm:justify-between dark:hover:text-emerald-400"
                    >
                        <div class="min-w-0 space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    v-if="ev.vehicle_plate"
                                    class="rounded bg-muted px-1.5 py-0.5 font-mono text-[11px] font-bold tracking-wider text-foreground"
                                >
                                    {{ ev.vehicle_plate }}
                                </span>
                                <span class="truncate text-sm font-medium text-foreground">{{ ev.title }}</span>
                                <Badge variant="secondary">{{ getCategoryLabel(ev.category) }}</Badge>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-xs text-muted-foreground">
                                <span class="inline-flex items-center gap-1">
                                    <Calendar class="size-3" />
                                    {{ formatNzDate(ev.serviced_at) }}
                                </span>
                                <span>{{ ev.workshop_name }}</span>
                                <span v-if="ev.odometer_km !== null">{{ formatKm(ev.odometer_km) }}</span>
                                <span v-if="ev.attachments_count > 0" class="inline-flex items-center gap-0.5">
                                    <Paperclip class="size-3" />
                                    {{ ev.attachments_count }}
                                </span>
                            </div>
                        </div>
                        <div class="shrink-0 text-sm font-semibold tabular-nums text-foreground sm:text-right">
                            {{ ev.total_cost !== null ? formatNzd(ev.total_cost) : '—' }}
                        </div>
                    </Link>
                </div>
            </Card>

            <!-- Open Mechanic Advisories Watchlist -->
            <Card class="min-w-0 p-5">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <AlertTriangle class="size-5 shrink-0 text-amber-600 dark:text-amber-400" />
                        <h2 class="truncate text-base font-semibold">Open Advisories</h2>
                    </div>
                    <Badge v-if="openRecommendations.length > 0" variant="warning">
                        {{ openRecommendations.length }}
                    </Badge>
                </div>

                <div
                    v-if="openRecommendations.length === 0"
                    class="rounded-lg border border-dashed border-border py-8 text-center"
                >
                    <CheckCircle2 class="mx-auto mb-2 size-8 text-emerald-600/70 dark:text-emerald-400/70" />
                    <p class="text-sm font-medium">No open mechanic advisories</p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Recommendations logged from inspections or services will appear here until resolved.
                    </p>
                </div>

                <div v-else class="space-y-3">
                    <div
                        v-for="rec in openRecommendations"
                        :key="rec.id"
                        class="rounded-lg border border-border bg-background/60 p-3 space-y-2"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <Link
                                :href="serviceEventShow.url(rec.id)"
                                class="flex min-w-0 items-center gap-1.5 hover:underline"
                            >
                                <span
                                    v-if="rec.plate"
                                    class="shrink-0 rounded bg-muted px-1.5 py-0.5 font-mono text-[11px] font-bold tracking-wider"
                                >
                                    {{ rec.plate }}
                                </span>
                                <span class="truncate text-xs font-medium text-muted-foreground">
                                    {{ formatNzDate(rec.serviced_at) }}
                                </span>
                            </Link>
                        </div>
                        <p class="text-sm leading-relaxed text-foreground whitespace-pre-line">
                            {{ rec.recommendations }}
                        </p>
                        <div class="flex items-center justify-between gap-2 pt-1">
                            <Link
                                :href="serviceEventShow.url(rec.id)"
                                class="text-xs font-medium text-muted-foreground hover:text-foreground hover:underline"
                            >
                                View service
                            </Link>
                            <Button
                                size="sm"
                                variant="outline"
                                :disabled="resolvingId === rec.id"
                                @click="resolveRecommendation(rec.id)"
                            >
                                <CheckCircle2 class="size-3.5" />
                                {{ resolvingId === rec.id ? 'Saving...' : 'Mark resolved' }}
                            </Button>
                        </div>
                    </div>
                </div>
            </Card>
        </div>
    </AppLayout>
</template>
