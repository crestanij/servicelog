<script setup lang="ts">
import EChart from '@/components/EChart.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import { formatKm, formatNzDate, formatNzd } from '@/lib/utils';
import { FUEL_TYPES, SERVICE_CATEGORIES, type NzCompliance } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Calendar,
    Car,
    CheckCircle2,
    Eye,
    EyeOff,
    FileText,
    Gauge,
    Paperclip,
    Printer,
    ShieldCheck,
    Wrench,
} from '@lucide/vue';
import { dossier as vehiclesDossier, photo as vehiclesPhoto, show as vehiclesShow } from '@routes/vehicles';
import type { EChartsCoreOption } from 'echarts/core';
import { computed } from 'vue';

interface VehicleSpecs {
    oil_grade?: string | null;
    oil_capacity?: string | null;
    tyre_size?: string | null;
    tyre_pressure?: string | null;
    wiper_size?: string | null;
    battery?: string | null;
}

interface DossierVehicle {
    id: number;
    plate: string;
    nickname: string | null;
    display_name: string;
    make: string;
    model: string;
    submodel: string | null;
    year: number | null;
    colour: string | null;
    vin: string | null;
    chassis: string | null;
    fuel_type: string;
    engine_cc: number | null;
    transmission: string | null;
    body_style: string | null;
    first_registered_nz_at: string | null;
    purchased_at: string | null;
    wof_expires_at: string | null;
    rego_expires_at: string | null;
    ruc_enabled: boolean;
    ruc_paid_to_km: number | null;
    specs_json: VehicleSpecs | null;
    has_photo: boolean;
}

interface OdometerPoint {
    id: number;
    date: string;
    km: number;
    source: string;
    notes: string | null;
}

interface DossierAnalytics {
    latest_km: number | null;
    latest_date: string | null;
    first_km: number | null;
    first_date: string | null;
    tracked_km: number;
    avg_km_per_day: number | null;
    avg_km_per_month: number | null;
    projected_annual_km: number | null;
    total_spend: number;
    service_count: number;
    cost_per_km: number | null;
    timeline: OdometerPoint[];
}

interface DossierEventItem {
    item_type: 'part' | 'consumable' | 'labour' | 'fee';
    name: string;
    brand: string | null;
    specification: string | null;
    quantity: number;
    unit: string | null;
    total_cost: number | null;
}

interface DossierEvent {
    id: number;
    serviced_at: string;
    odometer_km: number | null;
    title: string;
    category: string;
    workshop_name: string;
    invoice_number: string | null;
    total_cost: number | null;
    summary: string | null;
    attachments_count: number;
    items: DossierEventItem[];
}

const props = defineProps<{
    vehicle: DossierVehicle;
    analytics: DossierAnalytics;
    compliance: NzCompliance;
    events: DossierEvent[];
    hideCosts: boolean;
    generatedAt: string;
}>();

function toggleCosts() {
    router.get(
        vehiclesDossier.url(props.vehicle.id, {
            query: { hide_costs: props.hideCosts ? 0 : 1 },
        }),
        {},
        { preserveScroll: true },
    );
}

function printDossier() {
    window.print();
}

function fuelLabel(val: string): string {
    return FUEL_TYPES.find((f) => f.value === val)?.label ?? val;
}

function categoryLabel(val: string): string {
    return SERVICE_CATEGORIES.find((c) => c.value === val)?.label ?? val;
}

const hasSpecs = computed(() => {
    const s = props.vehicle.specs_json;
    if (!s) return false;
    return Boolean(s.oil_grade || s.oil_capacity || s.tyre_size || s.tyre_pressure || s.wiper_size || s.battery);
});

const odometerChartOption = computed<EChartsCoreOption>(() => {
    const points = props.analytics.timeline.map((p) => [p.date, p.km]);
    return {
        animation: false,
        tooltip: {
            trigger: 'axis',
        },
        grid: {
            left: 56,
            right: 20,
            top: 20,
            bottom: 32,
        },
        xAxis: {
            type: 'time',
            axisLabel: { fontSize: 11 },
        },
        yAxis: {
            type: 'value',
            axisLabel: {
                fontSize: 11,
                formatter: (val: number) => `${Math.round(val / 1000)}k`,
            },
            splitLine: { lineStyle: { type: 'dashed', opacity: 0.4 } },
        },
        series: [
            {
                name: 'Odometer (km)',
                type: 'line',
                smooth: false,
                symbol: 'circle',
                symbolSize: 6,
                lineStyle: { width: 2.5, color: '#059669' },
                itemStyle: { color: '#059669' },
                areaStyle: {
                    color: 'rgba(5, 150, 105, 0.12)',
                },
                data: points,
            },
        ],
    };
});
</script>

<template>
    <Head :title="`Resale Service Dossier — ${vehicle.plate}`" />

    <div class="min-h-dvh bg-muted/30 text-foreground print:bg-white print:text-black">
        <!-- Sticky Screen-Only Toolbar -->
        <header class="no-print sticky top-0 z-20 border-b border-border bg-background/95 backdrop-blur">
            <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-2 px-4 py-3">
                <Link :href="vehiclesShow.url(vehicle.id)">
                    <Button variant="ghost" size="sm">
                        <ArrowLeft class="size-4" />
                        Back to Vehicle
                    </Button>
                </Link>

                <div class="flex flex-wrap items-center gap-2">
                    <Button variant="outline" size="sm" @click="toggleCosts">
                        <Eye v-if="hideCosts" class="size-4" />
                        <EyeOff v-else class="size-4" />
                        {{ hideCosts ? 'Show Costs' : 'Hide Costs' }}
                    </Button>
                    <Button
                        size="sm"
                        class="bg-emerald-600 text-white hover:bg-emerald-700"
                        @click="printDossier"
                    >
                        <Printer class="size-4" />
                        Print / Save PDF
                    </Button>
                </div>
            </div>
        </header>

        <!-- Printable Sheet -->
        <main class="mx-auto max-w-4xl px-4 py-6 print:max-w-none print:p-0">
            <div class="space-y-6 rounded-xl border border-border bg-card p-6 shadow-xs sm:p-8 print:rounded-none print:border-0 print:bg-white print:p-0 print:shadow-none">
                <!-- Document Header -->
                <div class="flex flex-col gap-5 border-b border-border pb-6 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white">
                                <FileText class="size-3.5" />
                                ServiceLog Resale Dossier
                            </span>
                            <span class="text-xs text-muted-foreground">Generated {{ generatedAt }}</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <span class="inline-flex items-center rounded border-2 border-zinc-900 bg-white px-3 py-0.5 font-mono text-lg font-bold tracking-widest text-zinc-950 dark:border-zinc-200">
                                {{ vehicle.plate }}
                            </span>
                            <h1 class="text-2xl font-bold tracking-tight">
                                {{ [vehicle.year, vehicle.make, vehicle.model, vehicle.submodel].filter(Boolean).join(' ') }}
                            </h1>
                        </div>

                        <p class="text-sm text-muted-foreground">
                            {{
                                [
                                    fuelLabel(vehicle.fuel_type),
                                    vehicle.engine_cc ? `${vehicle.engine_cc.toLocaleString('en-NZ')} cc` : null,
                                    vehicle.transmission,
                                    vehicle.body_style,
                                    vehicle.colour,
                                ]
                                    .filter(Boolean)
                                    .join(' • ')
                            }}
                        </p>

                        <div class="flex flex-wrap gap-x-4 gap-y-1 pt-1 text-xs text-muted-foreground">
                            <span v-if="vehicle.vin">
                                VIN: <strong class="font-mono text-foreground">{{ vehicle.vin }}</strong>
                            </span>
                            <span v-if="vehicle.chassis">
                                Chassis: <strong class="font-mono text-foreground">{{ vehicle.chassis }}</strong>
                            </span>
                            <span v-if="vehicle.first_registered_nz_at">
                                First NZ Rego: <strong class="text-foreground">{{ formatNzDate(vehicle.first_registered_nz_at) }}</strong>
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="vehicle.has_photo"
                        class="aspect-[16/10] w-full shrink-0 overflow-hidden rounded-lg border border-border sm:w-48"
                    >
                        <img
                            :src="vehiclesPhoto.url(vehicle.id)"
                            :alt="vehicle.display_name"
                            class="h-full w-full object-cover"
                        />
                    </div>
                </div>

                <!-- Summary KPI & NZ Compliance Strip -->
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-lg border border-border bg-muted/30 p-3.5">
                        <p class="text-xs text-muted-foreground">Latest Odometer</p>
                        <p class="mt-1 text-lg font-bold tabular-nums">{{ formatKm(analytics.latest_km) }}</p>
                        <p v-if="analytics.latest_date" class="text-[11px] text-muted-foreground">
                            as of {{ formatNzDate(analytics.latest_date) }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-border bg-muted/30 p-3.5">
                        <p class="text-xs text-muted-foreground">Avg. Annual Usage</p>
                        <p class="mt-1 text-lg font-bold tabular-nums">
                            {{ analytics.projected_annual_km ? `${analytics.projected_annual_km.toLocaleString('en-NZ')} km` : '—' }}
                        </p>
                        <p v-if="analytics.tracked_km > 0" class="text-[11px] text-muted-foreground">
                            {{ formatKm(analytics.tracked_km) }} tracked
                        </p>
                    </div>

                    <div class="rounded-lg border border-border bg-muted/30 p-3.5">
                        <p class="text-xs text-muted-foreground">Logged Services</p>
                        <p class="mt-1 text-lg font-bold tabular-nums">{{ analytics.service_count }}</p>
                        <p class="text-[11px] text-muted-foreground">Verified logbook entries</p>
                    </div>

                    <div v-if="!hideCosts" class="rounded-lg border border-border bg-muted/30 p-3.5">
                        <p class="text-xs text-muted-foreground">Documented Spend</p>
                        <p class="mt-1 text-lg font-bold tabular-nums">{{ formatNzd(analytics.total_spend) }}</p>
                        <p v-if="analytics.cost_per_km !== null" class="text-[11px] text-muted-foreground">
                            ${{ analytics.cost_per_km.toFixed(2) }} / km
                        </p>
                    </div>
                    <div v-else class="rounded-lg border border-border bg-muted/30 p-3.5">
                        <p class="text-xs text-muted-foreground">Pricing Display</p>
                        <p class="mt-1 text-sm font-semibold">Buyer Redacted Mode</p>
                        <p class="text-[11px] text-muted-foreground">Costs hidden by seller</p>
                    </div>
                </div>

                <!-- NZ Compliance Banner -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="flex items-center gap-3 rounded-lg border border-border p-3">
                        <ShieldCheck class="size-5 shrink-0 text-emerald-600" />
                        <div class="min-w-0">
                            <p class="text-xs text-muted-foreground">WOF / COF Expiry</p>
                            <p class="text-sm font-semibold">{{ formatNzDate(compliance.wof.expires_at) }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 rounded-lg border border-border p-3">
                        <CheckCircle2 class="size-5 shrink-0 text-emerald-600" />
                        <div class="min-w-0">
                            <p class="text-xs text-muted-foreground">NZ Rego Expiry</p>
                            <p class="text-sm font-semibold">{{ formatNzDate(compliance.rego.expires_at) }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 rounded-lg border border-border p-3">
                        <Gauge class="size-5 shrink-0 text-emerald-600" />
                        <div class="min-w-0">
                            <p class="text-xs text-muted-foreground">Road User Charges (RUC)</p>
                            <p class="text-sm font-semibold">
                                <template v-if="compliance.ruc.enabled">
                                    Paid to {{ formatKm(compliance.ruc.paid_to_km) }}
                                </template>
                                <template v-else>Not applicable (Petrol/Hybrid)</template>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Glovebox Specs Summary -->
                <div v-if="hasSpecs && vehicle.specs_json" class="rounded-lg border border-border p-4">
                    <h2 class="mb-2.5 flex items-center gap-2 text-sm font-semibold">
                        <Car class="size-4 text-emerald-600" />
                        Vehicle Maintenance Specs
                    </h2>
                    <div class="grid grid-cols-2 gap-3 text-xs sm:grid-cols-3">
                        <div v-if="vehicle.specs_json.oil_grade">
                            <span class="text-muted-foreground">Oil Grade:</span>
                            <p class="font-medium">{{ vehicle.specs_json.oil_grade }}</p>
                        </div>
                        <div v-if="vehicle.specs_json.oil_capacity">
                            <span class="text-muted-foreground">Oil Capacity:</span>
                            <p class="font-medium">{{ vehicle.specs_json.oil_capacity }}</p>
                        </div>
                        <div v-if="vehicle.specs_json.tyre_size">
                            <span class="text-muted-foreground">Tyre Size:</span>
                            <p class="font-medium">{{ vehicle.specs_json.tyre_size }}</p>
                        </div>
                        <div v-if="vehicle.specs_json.tyre_pressure">
                            <span class="text-muted-foreground">Tyre Pressure:</span>
                            <p class="font-medium">{{ vehicle.specs_json.tyre_pressure }}</p>
                        </div>
                        <div v-if="vehicle.specs_json.battery">
                            <span class="text-muted-foreground">Battery:</span>
                            <p class="font-medium">{{ vehicle.specs_json.battery }}</p>
                        </div>
                        <div v-if="vehicle.specs_json.wiper_size">
                            <span class="text-muted-foreground">Wiper Blades:</span>
                            <p class="font-medium">{{ vehicle.specs_json.wiper_size }}</p>
                        </div>
                    </div>
                </div>

                <!-- Odometer Progression Chart -->
                <div v-if="analytics.timeline.length >= 2" class="break-inside-avoid rounded-lg border border-border p-4">
                    <h2 class="mb-2 flex items-center gap-2 text-sm font-semibold">
                        <Gauge class="size-4 text-emerald-600" />
                        Verified Odometer Progression ({{ analytics.timeline.length }} readings)
                    </h2>
                    <EChart :option="odometerChartOption" height="240px" />
                </div>

                <!-- Chronological Service Logbook -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between border-b border-border pb-2">
                        <h2 class="flex items-center gap-2 text-base font-semibold">
                            <Wrench class="size-4 text-emerald-600" />
                            Complete Service & Maintenance History
                        </h2>
                        <span class="text-xs text-muted-foreground">{{ events.length }} records</span>
                    </div>

                    <div v-if="events.length === 0" class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted-foreground">
                        No service events recorded yet.
                    </div>

                    <div v-else class="space-y-4">
                        <article
                            v-for="ev in events"
                            :key="ev.id"
                            class="break-inside-avoid rounded-lg border border-border p-4"
                        >
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                                            <Calendar class="size-3.5" />
                                            {{ formatNzDate(ev.serviced_at) }}
                                        </span>
                                        <span v-if="ev.odometer_km !== null" class="text-xs font-medium text-muted-foreground">
                                            • {{ formatKm(ev.odometer_km) }}
                                        </span>
                                        <Badge variant="outline" class="text-[11px]">
                                            {{ categoryLabel(ev.category) }}
                                        </Badge>
                                    </div>
                                    <h3 class="text-base font-semibold">{{ ev.title }}</h3>
                                    <p class="text-xs text-muted-foreground">
                                        Performed by <strong class="text-foreground">{{ ev.workshop_name }}</strong>
                                        <span v-if="ev.invoice_number"> • Invoice #{{ ev.invoice_number }}</span>
                                        <span v-if="ev.attachments_count > 0" class="ml-2 inline-flex items-center gap-1">
                                            <Paperclip class="size-3" />
                                            {{ ev.attachments_count }} receipt{{ ev.attachments_count === 1 ? '' : 's' }} on file
                                        </span>
                                    </p>
                                </div>

                                <div v-if="!hideCosts && ev.total_cost !== null" class="shrink-0 text-left sm:text-right">
                                    <p class="text-base font-bold tabular-nums">{{ formatNzd(ev.total_cost) }}</p>
                                </div>
                            </div>

                            <p v-if="ev.summary" class="mt-2.5 text-sm text-muted-foreground">
                                {{ ev.summary }}
                            </p>

                            <!-- Parts & Consumables Replaced -->
                            <div v-if="ev.items.length > 0" class="mt-3 overflow-x-auto rounded-md border border-border">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-muted/50 text-[11px] uppercase tracking-wide text-muted-foreground">
                                        <tr>
                                            <th class="px-3 py-2 font-medium">Item / Work</th>
                                            <th class="px-3 py-2 font-medium">Type</th>
                                            <th class="px-3 py-2 font-medium">Brand / Spec</th>
                                            <th class="px-3 py-2 text-right font-medium">Qty</th>
                                            <th v-if="!hideCosts" class="px-3 py-2 text-right font-medium">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-border">
                                        <tr v-for="(item, idx) in ev.items" :key="idx">
                                            <td class="px-3 py-1.5 font-medium">{{ item.name }}</td>
                                            <td class="px-3 py-1.5 capitalize text-muted-foreground">{{ item.item_type }}</td>
                                            <td class="px-3 py-1.5 text-muted-foreground">
                                                {{ [item.brand, item.specification].filter(Boolean).join(' • ') || '—' }}
                                            </td>
                                            <td class="px-3 py-1.5 text-right tabular-nums">
                                                {{ item.quantity }}{{ item.unit ? ` ${item.unit}` : '' }}
                                            </td>
                                            <td v-if="!hideCosts" class="px-3 py-1.5 text-right tabular-nums">
                                                {{ item.total_cost !== null ? formatNzd(item.total_cost) : '—' }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </article>
                    </div>
                </div>

                <!-- Footer -->
                <footer class="border-t border-border pt-4 text-center text-xs text-muted-foreground">
                    ServiceLog — Personal NZ Vehicle Maintenance Logbook • Generated {{ generatedAt }}
                </footer>
            </div>
        </main>
    </div>
</template>
