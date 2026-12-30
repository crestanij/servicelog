<script setup lang="ts">
import EChart from '@/components/EChart.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Dialog from '@/components/ui/Dialog.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import Select from '@/components/ui/Select.vue';
import Textarea from '@/components/ui/Textarea.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatKm, formatNzDate, formatNzd } from '@/lib/utils';
import {
    FUEL_TYPES,
    SERVICE_CATEGORIES,
    type DateCompliance,
    type EvaluatedSchedule,
    type NzCompliance,
    type RucCompliance,
    type ServiceAttachmentRecord,
    type ServiceItemRecord,
} from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    BarChart3,
    Calendar,
    CalendarPlus,
    Camera,
    Car,
    CheckCircle2,
    ChevronDown,
    ChevronUp,
    ClipboardPaste,
    ExternalLink,
    FileText,
    Gauge,
    Info,
    Loader2,
    Paperclip,
    Pencil,
    Plus,
    Search,
    ShieldCheck,
    Sparkles,
    Trash2,
    Wrench,
} from '@lucide/vue';
import { show as attachmentsShow, thumbnail as attachmentsThumbnail } from '@routes/attachments';
import { index as ingestionsIndex } from '@routes/ingestions';
import {
    destroy as odometerDestroy,
    importMethod as odometerImport,
    store as odometerStore,
} from '@routes/odometer';
import { parseText as plateParseText } from '@routes/plate-lookup';
import {
    complete as schedulesComplete,
    destroy as schedulesDestroy,
    store as schedulesStore,
} from '@routes/schedules';
import { create as serviceEventsCreate, show as serviceEventsShow } from '@routes/service-events';
import {
    destroy as vehiclesDestroy,
    dossier as vehiclesDossier,
    edit as vehiclesEdit,
    ics as vehiclesIcs,
    index as vehiclesIndex,
    photo as vehiclesPhoto,
} from '@routes/vehicles';
import axios from 'axios';
import type { EChartsCoreOption } from 'echarts/core';
import { computed, ref } from 'vue';

interface VehicleSpecs {
    oil_grade?: string | null;
    oil_capacity?: string | null;
    tyre_size?: string | null;
    tyre_pressure?: string | null;
    wiper_size?: string | null;
    battery?: string | null;
}

interface VehicleDetail {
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
    sold_at: string | null;
    is_active: boolean;
    wof_expires_at: string | null;
    rego_expires_at: string | null;
    ruc_enabled: boolean;
    ruc_paid_to_km: number | null;
    ruc_licence_number: string | null;
    specs_json: VehicleSpecs | null;
    external_source: string | null;
    notes: string | null;
    has_photo: boolean;
}

interface OdometerPoint {
    id: number;
    date: string;
    km: number;
    source: string;
    service_event_id: number | null;
    notes: string | null;
}

interface ForecastPoint {
    date: string;
    km: number;
}

interface AnnualDistanceRow {
    year: string;
    km: number;
}

interface SpendByYearRow {
    year: string;
    parts: number;
    consumables: number;
    labour: number;
    other: number;
    total: number;
}

interface SpendByCategoryRow {
    category: string;
    label: string;
    total: number;
    count: number;
}

interface SpendByWorkshopRow {
    workshop: string;
    total: number;
    count: number;
}

interface VehicleAnalytics {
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
    forecast: ForecastPoint[];
    annual_distance: AnnualDistanceRow[];
    spend_by_year: SpendByYearRow[];
    spend_by_category: SpendByCategoryRow[];
    spend_by_workshop: SpendByWorkshopRow[];
}

interface ShowServiceEvent {
    id: number;
    serviced_at: string;
    odometer_km: number | null;
    title: string;
    category: string;
    workshop: { id: number; name: string; type: string } | null;
    performed_by: string | null;
    invoice_number: string | null;
    labour_cost: number | null;
    parts_cost: number | null;
    total_cost: number | null;
    gst_included: boolean;
    summary: string | null;
    recommendations: string | null;
    recommendations_resolved: boolean;
    items: ServiceItemRecord[];
    attachments: ServiceAttachmentRecord[];
}

interface ImportedOdometerCandidate {
    date: string;
    km: number;
    source: string;
    notes: string;
    anomaly: boolean;
    selected: boolean;
}

type ActiveTab = 'overview' | 'logbook' | 'odometer' | 'compliance' | 'specs';

const props = defineProps<{
    vehicle: VehicleDetail;
    analytics: VehicleAnalytics;
    compliance: NzCompliance;
    schedules: EvaluatedSchedule[];
    events: ShowServiceEvent[];
    workshops: Array<{ id: number; name: string; type: string }>;
}>();

const activeTab = ref<ActiveTab>('overview');

// Service Logbook filters
const logbookSearch = ref('');
const logbookCategory = ref('all');

// Odometer form & CarJam paste importer
const odometerInputRef = ref<InstanceType<typeof Input> | null>(null);
const odometerForm = useForm({
    recorded_at: new Date().toISOString().slice(0, 10),
    odometer_km: props.analytics.latest_km ? String(props.analytics.latest_km) : '',
    notes: '',
});

const importPasteOpen = ref(false);
const importPasteText = ref('');
const importParsing = ref(false);
const importParseError = ref<string | null>(null);
const importCandidates = ref<ImportedOdometerCandidate[]>([]);
const importSubmitting = ref(false);

// Maintenance Schedule add & complete dialog
const showAddSchedule = ref(false);
const scheduleForm = useForm({
    name: '',
    category: 'routine_service',
    interval_km: '15000',
    interval_months: '12',
    last_completed_at: '',
    last_completed_km: '',
    notes: '',
});

const completingSchedule = ref<EvaluatedSchedule | null>(null);
const completeForm = useForm({
    completed_at: new Date().toISOString().slice(0, 10),
    completed_km: '',
});

// Delete vehicle confirmation dialog
const deleteDialogOpen = ref(false);
const deletingVehicle = ref(false);

// Helpers
function fuelLabel(val: string): string {
    return FUEL_TYPES.find((f) => f.value === val)?.label ?? val;
}

function categoryLabel(val: string): string {
    return SERVICE_CATEGORIES.find((c) => c.value === val)?.label ?? val;
}

function complianceVariant(
    status: DateCompliance['status'] | RucCompliance['status'] | EvaluatedSchedule['status'],
): 'success' | 'warning' | 'destructive' | 'secondary' {
    switch (status) {
        case 'ok':
            return 'success';
        case 'due_soon':
            return 'warning';
        case 'overdue':
            return 'destructive';
        default:
            return 'secondary';
    }
}

function odometerSourceLabel(source: string): string {
    switch (source) {
        case 'service_event':
            return 'Service Event';
        case 'manual':
            return 'Manual';
        case 'carjam_import':
            return 'CarJam / WOF';
        default:
            return source.replace(/_/g, ' ');
    }
}

function jumpToOdometerLog() {
    activeTab.value = 'odometer';
    setTimeout(() => {
        odometerInputRef.value?.focus();
    }, 50);
}

// Computed: Service Logbook filtering
const filteredEvents = computed(() => {
    const q = logbookSearch.value.trim().toLowerCase();
    return props.events.filter((ev) => {
        if (logbookCategory.value !== 'all' && ev.category !== logbookCategory.value) {
            return false;
        }
        if (!q) return true;
        const text = [
            ev.title,
            ev.summary ?? '',
            ev.workshop?.name ?? '',
            ev.performed_by ?? '',
            ev.invoice_number ?? '',
            ev.recommendations ?? '',
            ...ev.items.map((i) => `${i.name} ${i.brand ?? ''} ${i.part_number ?? ''}`),
        ]
            .join(' ')
            .toLowerCase();
        return text.includes(q);
    });
});

const openRecommendationsCount = computed(
    () => props.events.filter((e) => Boolean(e.recommendations && !e.recommendations_resolved)).length,
);

const dueSchedulesCount = computed(
    () => props.schedules.filter((s) => s.status === 'overdue' || s.status === 'due_soon').length,
);

// Computed: Odometer table (newest first with delta km)
const odometerRowsDesc = computed(() => {
    const sorted = [...props.analytics.timeline];
    const withDelta = sorted.map((row, idx) => {
        const prev = idx > 0 ? sorted[idx - 1] : null;
        return {
            ...row,
            delta_km: prev ? row.km - prev.km : null,
        };
    });
    return withDelta.reverse();
});

const selectedImportCount = computed(() => importCandidates.value.filter((c) => c.selected).length);

const externalLinks = computed(() => {
    const encoded = encodeURIComponent(props.vehicle.plate);
    return {
        carjam: `https://www.carjam.co.nz/car/?plate=${encoded}`,
        rightcar: `https://rightcar.govt.nz/detail?plate=${encoded}`,
        nzta: 'https://transact.nzta.govt.nz/transactions/CheckExpiry/entry',
    };
});

// ========================
// ECHARTS 6 OPTIONS
// ========================
const odometerChartOption = computed<EChartsCoreOption>(() => {
    const allPoints = props.analytics.timeline.map((p) => [p.date, p.km]);
    const servicePoints = props.analytics.timeline
        .filter((p) => p.source === 'service_event')
        .map((p) => [p.date, p.km]);
    const manualPoints = props.analytics.timeline
        .filter((p) => p.source === 'manual')
        .map((p) => [p.date, p.km]);
    const importPoints = props.analytics.timeline
        .filter((p) => p.source !== 'service_event' && p.source !== 'manual')
        .map((p) => [p.date, p.km]);
    const forecastPoints = props.analytics.forecast.map((p) => [p.date, p.km]);

    return {
        tooltip: {
            trigger: 'axis',
        },
        legend: {
            bottom: 0,
            type: 'scroll',
        },
        grid: {
            left: 56,
            right: 20,
            top: 20,
            bottom: 42,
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
            splitLine: { lineStyle: { type: 'dashed', opacity: 0.3 } },
        },
        series: [
            {
                name: 'Odometer Trend',
                type: 'line',
                showSymbol: false,
                smooth: false,
                lineStyle: { width: 2, color: '#10b981' },
                areaStyle: { color: 'rgba(16, 185, 129, 0.08)' },
                data: allPoints,
                tooltip: { show: false },
            },
            {
                name: 'Service Events',
                type: 'scatter',
                symbol: 'circle',
                symbolSize: 9,
                itemStyle: { color: '#10b981' },
                data: servicePoints,
            },
            {
                name: 'Manual Readings',
                type: 'scatter',
                symbol: 'diamond',
                symbolSize: 9,
                itemStyle: { color: '#3b82f6' },
                data: manualPoints,
            },
            {
                name: 'CarJam / WOF Imports',
                type: 'scatter',
                symbol: 'triangle',
                symbolSize: 9,
                itemStyle: { color: '#f59e0b' },
                data: importPoints,
            },
            ...(forecastPoints.length >= 2
                ? [
                      {
                          name: '12-Month Forecast',
                          type: 'line',
                          smooth: false,
                          symbol: 'circle',
                          symbolSize: 5,
                          lineStyle: { width: 2, type: 'dashed', color: '#8b5cf6' },
                          itemStyle: { color: '#8b5cf6' },
                          data: forecastPoints,
                      },
                  ]
                : []),
        ],
    };
});

const annualDistanceOption = computed<EChartsCoreOption>(() => ({
    tooltip: {
        trigger: 'axis',
        axisPointer: { type: 'shadow' },
    },
    grid: {
        left: 56,
        right: 16,
        top: 20,
        bottom: 32,
    },
    xAxis: {
        type: 'category',
        data: props.analytics.annual_distance.map((r) => r.year),
    },
    yAxis: {
        type: 'value',
        axisLabel: {
            fontSize: 11,
            formatter: (val: number) => `${Math.round(val / 1000)}k`,
        },
        splitLine: { lineStyle: { type: 'dashed', opacity: 0.3 } },
    },
    series: [
        {
            name: 'Distance (km)',
            type: 'bar',
            barMaxWidth: 40,
            itemStyle: { color: '#10b981', borderRadius: [4, 4, 0, 0] },
            data: props.analytics.annual_distance.map((r) => r.km),
        },
    ],
}));

const spendByYearOption = computed<EChartsCoreOption>(() => ({
    tooltip: {
        trigger: 'axis',
        axisPointer: { type: 'shadow' },
    },
    legend: {
        bottom: 0,
        type: 'scroll',
    },
    grid: {
        left: 56,
        right: 16,
        top: 20,
        bottom: 42,
    },
    xAxis: {
        type: 'category',
        data: props.analytics.spend_by_year.map((r) => r.year),
    },
    yAxis: {
        type: 'value',
        axisLabel: {
            fontSize: 11,
            formatter: (val: number) => `$${val}`,
        },
        splitLine: { lineStyle: { type: 'dashed', opacity: 0.3 } },
    },
    series: [
        {
            name: 'Parts',
            type: 'bar',
            stack: 'spend',
            barMaxWidth: 42,
            itemStyle: { color: '#10b981' },
            data: props.analytics.spend_by_year.map((r) => r.parts),
        },
        {
            name: 'Consumables',
            type: 'bar',
            stack: 'spend',
            barMaxWidth: 42,
            itemStyle: { color: '#3b82f6' },
            data: props.analytics.spend_by_year.map((r) => r.consumables),
        },
        {
            name: 'Labour',
            type: 'bar',
            stack: 'spend',
            barMaxWidth: 42,
            itemStyle: { color: '#f59e0b' },
            data: props.analytics.spend_by_year.map((r) => r.labour),
        },
        {
            name: 'Other',
            type: 'bar',
            stack: 'spend',
            barMaxWidth: 42,
            itemStyle: { color: '#8b5cf6', borderRadius: [4, 4, 0, 0] },
            data: props.analytics.spend_by_year.map((r) => r.other),
        },
    ],
}));

const spendByCategoryOption = computed<EChartsCoreOption>(() => ({
    tooltip: {
        trigger: 'item',
        formatter: '{b}: ${c} ({d}%)',
    },
    legend: {
        bottom: 0,
        type: 'scroll',
    },
    series: [
        {
            name: 'Spend by Category',
            type: 'pie',
            radius: ['45%', '72%'],
            center: ['50%', '44%'],
            avoidLabelOverlap: true,
            itemStyle: { borderRadius: 4 },
            label: { show: false },
            data: props.analytics.spend_by_category
                .filter((c) => c.total > 0)
                .map((c) => ({ name: c.label, value: c.total })),
        },
    ],
}));

const spendByWorkshopOption = computed<EChartsCoreOption>(() => {
    const top = props.analytics.spend_by_workshop.filter((w) => w.total > 0).slice(0, 8).reverse();
    return {
        tooltip: {
            trigger: 'axis',
            axisPointer: { type: 'shadow' },
        },
        grid: {
            left: 120,
            right: 24,
            top: 12,
            bottom: 28,
        },
        xAxis: {
            type: 'value',
            axisLabel: {
                fontSize: 11,
                formatter: (val: number) => `$${val}`,
            },
            splitLine: { lineStyle: { type: 'dashed', opacity: 0.3 } },
        },
        yAxis: {
            type: 'category',
            data: top.map((w) => w.workshop),
            axisLabel: {
                width: 110,
                overflow: 'truncate',
                fontSize: 11,
            },
        },
        series: [
            {
                name: 'Total Spend ($)',
                type: 'bar',
                barMaxWidth: 24,
                itemStyle: { color: '#3b82f6', borderRadius: [0, 4, 4, 0] },
                data: top.map((w) => w.total),
            },
        ],
    };
});

// ========================
// ACTIONS
// ========================
function submitOdometer() {
    odometerForm.post(odometerStore.url(props.vehicle.id), {
        preserveScroll: true,
        onSuccess: () => {
            odometerForm.reset('notes');
        },
    });
}

function deleteOdometer(readingId: number) {
    if (!window.confirm('Remove this odometer reading?')) return;
    router.delete(odometerDestroy.url(readingId), { preserveScroll: true });
}

async function parseCarJamOdometerText() {
    if (!importPasteText.value.trim()) return;
    importParsing.value = true;
    importParseError.value = null;

    try {
        const res = await axios.post<{
            odometer_history?: ImportedOdometerCandidate[];
            message?: string;
        }>(
            plateParseText.url(),
            { text: importPasteText.value, plate: props.vehicle.plate },
            {
                withCredentials: true,
                withXSRFToken: true,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
            },
        );
        const rows = res.data.odometer_history ?? [];
        importCandidates.value = rows.map((r) => ({
            ...r,
            selected: r.selected ?? !r.anomaly,
        }));
        if (rows.length === 0) {
            importParseError.value = 'No odometer readings were found in that text. Copy the full CarJam odometer history section.';
        }
    } catch {
        importParseError.value = 'Failed to parse text. Please try again.';
    } finally {
        importParsing.value = false;
    }
}

function submitImportedReadings() {
    const selected = importCandidates.value
        .filter((r) => r.selected)
        .map((r) => ({
            date: r.date,
            km: r.km,
            source: r.source || 'carjam_import',
            notes: r.notes || 'Imported from CarJam',
        }));
    if (selected.length === 0) return;

    importSubmitting.value = true;
    router.post(
        odometerImport.url(props.vehicle.id),
        { readings: selected },
        {
            preserveScroll: true,
            onSuccess: () => {
                importCandidates.value = [];
                importPasteText.value = '';
                importPasteOpen.value = false;
            },
            onFinish: () => {
                importSubmitting.value = false;
            },
        },
    );
}

function submitSchedule() {
    scheduleForm.post(schedulesStore.url(props.vehicle.id), {
        preserveScroll: true,
        onSuccess: () => {
            scheduleForm.reset();
            scheduleForm.category = 'routine_service';
            scheduleForm.interval_km = '15000';
            scheduleForm.interval_months = '12';
            showAddSchedule.value = false;
        },
    });
}

function openCompleteDialog(s: EvaluatedSchedule) {
    completingSchedule.value = s;
    completeForm.completed_at = new Date().toISOString().slice(0, 10);
    completeForm.completed_km = props.analytics.latest_km ? String(props.analytics.latest_km) : '';
}

function submitCompleteSchedule() {
    if (!completingSchedule.value) return;
    completeForm.post(schedulesComplete.url(completingSchedule.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            completingSchedule.value = null;
        },
    });
}

function deleteSchedule(scheduleId: number, name: string) {
    if (!window.confirm(`Delete maintenance schedule "${name}"?`)) return;
    router.delete(schedulesDestroy.url(scheduleId), { preserveScroll: true });
}

function confirmDeleteVehicle() {
    deletingVehicle.value = true;
    router.delete(vehiclesDestroy.url(props.vehicle.id), {
        onFinish: () => {
            deletingVehicle.value = false;
        },
    });
}

function progressBarColor(pct: number | null): string {
    if (pct === null) return 'bg-muted-foreground/30';
    if (pct >= 100) return 'bg-destructive';
    if (pct >= 80) return 'bg-amber-500';
    return 'bg-emerald-500';
}
</script>

<template>
    <Head :title="`${vehicle.display_name} (${vehicle.plate})`" />
    <AppLayout :title="vehicle.display_name">
        <div class="space-y-5">
            <!-- Back Link -->
            <div>
                <Link
                    :href="vehiclesIndex.url()"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft class="size-3.5" />
                    Back to Garage
                </Link>
            </div>

            <!-- Hero Header Card -->
            <Card class="overflow-hidden">
                <div class="flex flex-col gap-5 p-5 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-center">
                        <div class="aspect-[16/10] w-full shrink-0 overflow-hidden rounded-lg border border-border bg-muted sm:w-44">
                            <img
                                v-if="vehicle.has_photo"
                                :src="vehiclesPhoto.url(vehicle.id)"
                                :alt="vehicle.display_name"
                                class="h-full w-full object-cover"
                            />
                            <div v-else class="flex h-full w-full items-center justify-center text-muted-foreground/40">
                                <Car class="size-12" />
                            </div>
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center rounded border-2 border-zinc-900 bg-white px-2.5 py-0.5 font-mono text-sm font-bold tracking-widest text-zinc-950 dark:border-zinc-200"
                                >
                                    {{ vehicle.plate }}
                                </span>
                                <Badge v-if="!vehicle.is_active" variant="secondary">Sold / Archived</Badge>
                                <Badge v-if="openRecommendationsCount > 0" variant="warning" class="gap-1">
                                    <AlertTriangle class="size-3" />
                                    {{ openRecommendationsCount }} Mechanic Advisory
                                </Badge>
                            </div>
                            <h1 class="truncate text-2xl font-bold tracking-tight">
                                {{ vehicle.display_name }}
                            </h1>
                            <p class="text-sm text-muted-foreground">
                                {{
                                    [
                                        vehicle.year,
                                        vehicle.make,
                                        vehicle.model,
                                        vehicle.submodel,
                                        fuelLabel(vehicle.fuel_type),
                                        vehicle.engine_cc ? `${vehicle.engine_cc.toLocaleString('en-NZ')} cc` : null,
                                        vehicle.colour,
                                    ]
                                        .filter(Boolean)
                                        .join(' • ')
                                }}
                            </p>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="flex flex-wrap gap-2">
                        <Link :href="serviceEventsCreate.url(vehicle.id)">
                            <Button size="sm" class="bg-emerald-600 text-white hover:bg-emerald-700">
                                <Plus class="size-4" />
                                Log Service
                            </Button>
                        </Link>
                        <Link :href="ingestionsIndex.url({ query: { vehicle_id: vehicle.id } })">
                            <Button size="sm" variant="outline">
                                <Camera class="size-4" />
                                Scan Invoice
                            </Button>
                        </Link>
                        <Button size="sm" variant="outline" @click="jumpToOdometerLog">
                            <Gauge class="size-4" />
                            Log Odometer
                        </Button>
                        <Link :href="vehiclesDossier.url(vehicle.id)">
                            <Button size="sm" variant="outline">
                                <FileText class="size-4" />
                                Resale Dossier
                            </Button>
                        </Link>
                        <a
                            :href="vehiclesIcs.url(vehicle.id)"
                            class="inline-flex h-10 items-center justify-center gap-1.5 rounded-md border border-input bg-background px-3 text-xs font-medium shadow-xs hover:bg-accent md:h-8"
                        >
                            <CalendarPlus class="size-3.5" />
                            Export .ics
                        </a>
                        <Link :href="vehiclesEdit.url(vehicle.id)">
                            <Button size="sm" variant="ghost">
                                <Pencil class="size-4" />
                                Edit
                            </Button>
                        </Link>
                    </div>
                </div>
            </Card>

            <!-- Top KPI Strip -->
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Card class="p-4">
                    <p class="text-xs font-medium text-muted-foreground">Current Odometer</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums">{{ formatKm(analytics.latest_km) }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        <template v-if="analytics.latest_date">
                            Updated {{ formatNzDate(analytics.latest_date) }}
                            <span v-if="analytics.tracked_km > 0"> • {{ formatKm(analytics.tracked_km) }} tracked</span>
                        </template>
                        <template v-else>No readings logged yet</template>
                    </p>
                </Card>

                <Card class="p-4">
                    <p class="text-xs font-medium text-muted-foreground">Projected Annual Distance</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums">
                        {{ analytics.projected_annual_km ? `${analytics.projected_annual_km.toLocaleString('en-NZ')} km` : '—' }}
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        <template v-if="analytics.avg_km_per_month !== null">
                            ~{{ analytics.avg_km_per_month.toLocaleString('en-NZ') }} km/mo • {{ analytics.avg_km_per_day }} km/day
                        </template>
                        <template v-else>Log 2+ readings to calculate pace</template>
                    </p>
                </Card>

                <Card class="p-4">
                    <p class="text-xs font-medium text-muted-foreground">Total Lifetime Spend</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums">{{ formatNzd(analytics.total_spend) }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ analytics.service_count }} {{ analytics.service_count === 1 ? 'service' : 'services' }}
                        <span v-if="analytics.cost_per_km !== null"> • NZ${{ analytics.cost_per_km.toFixed(2) }}/km</span>
                    </p>
                </Card>

                <Card class="p-4">
                    <p class="text-xs font-medium text-muted-foreground">NZ Compliance Status</p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <Badge :variant="complianceVariant(compliance.wof.status)">
                            WOF: {{ compliance.wof.expires_at ? formatNzDate(compliance.wof.expires_at) : 'Unset' }}
                        </Badge>
                        <Badge :variant="complianceVariant(compliance.rego.status)">
                            Rego: {{ compliance.rego.expires_at ? formatNzDate(compliance.rego.expires_at) : 'Unset' }}
                        </Badge>
                        <Badge v-if="compliance.ruc.enabled" :variant="complianceVariant(compliance.ruc.status)">
                            RUC:
                            {{
                                compliance.ruc.remaining_km !== null
                                    ? `${compliance.ruc.remaining_km.toLocaleString('en-NZ')} km`
                                    : 'Unset'
                            }}
                        </Badge>
                    </div>
                </Card>
            </div>

            <!-- Tab Bar -->
            <div class="border-b border-border">
                <nav class="-mb-px flex gap-1 overflow-x-auto no-scrollbar" aria-label="Vehicle sections">
                    <button
                        type="button"
                        :class="[
                            'inline-flex min-h-11 shrink-0 items-center gap-2 border-b-2 px-3.5 text-sm font-medium transition-colors cursor-pointer',
                            activeTab === 'overview'
                                ? 'border-emerald-600 text-emerald-600 dark:border-emerald-400 dark:text-emerald-400'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        ]"
                        @click="activeTab = 'overview'"
                    >
                        <BarChart3 class="size-4" />
                        Overview &amp; Charts
                    </button>

                    <button
                        type="button"
                        :class="[
                            'inline-flex min-h-11 shrink-0 items-center gap-2 border-b-2 px-3.5 text-sm font-medium transition-colors cursor-pointer',
                            activeTab === 'logbook'
                                ? 'border-emerald-600 text-emerald-600 dark:border-emerald-400 dark:text-emerald-400'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        ]"
                        @click="activeTab = 'logbook'"
                    >
                        <Wrench class="size-4" />
                        Service Logbook
                        <Badge variant="secondary" class="px-1.5 text-[10px]">{{ events.length }}</Badge>
                    </button>

                    <button
                        type="button"
                        :class="[
                            'inline-flex min-h-11 shrink-0 items-center gap-2 border-b-2 px-3.5 text-sm font-medium transition-colors cursor-pointer',
                            activeTab === 'odometer'
                                ? 'border-emerald-600 text-emerald-600 dark:border-emerald-400 dark:text-emerald-400'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        ]"
                        @click="activeTab = 'odometer'"
                    >
                        <Gauge class="size-4" />
                        Odometer
                        <Badge variant="secondary" class="px-1.5 text-[10px]">{{ analytics.timeline.length }}</Badge>
                    </button>

                    <button
                        type="button"
                        :class="[
                            'inline-flex min-h-11 shrink-0 items-center gap-2 border-b-2 px-3.5 text-sm font-medium transition-colors cursor-pointer',
                            activeTab === 'compliance'
                                ? 'border-emerald-600 text-emerald-600 dark:border-emerald-400 dark:text-emerald-400'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        ]"
                        @click="activeTab = 'compliance'"
                    >
                        <ShieldCheck class="size-4" />
                        Maintenance &amp; NZ Compliance
                        <Badge v-if="dueSchedulesCount > 0" variant="warning" class="px-1.5 text-[10px]">
                            {{ dueSchedulesCount }}
                        </Badge>
                    </button>

                    <button
                        type="button"
                        :class="[
                            'inline-flex min-h-11 shrink-0 items-center gap-2 border-b-2 px-3.5 text-sm font-medium transition-colors cursor-pointer',
                            activeTab === 'specs'
                                ? 'border-emerald-600 text-emerald-600 dark:border-emerald-400 dark:text-emerald-400'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        ]"
                        @click="activeTab = 'specs'"
                    >
                        <Info class="size-4" />
                        Specs &amp; Info
                    </button>
                </nav>
            </div>

            <!-- ========================================== -->
            <!-- TAB 1: OVERVIEW & CHARTS                   -->
            <!-- ========================================== -->
            <div v-if="activeTab === 'overview'" class="space-y-5">
                <!-- Chart 1: Odometer Over Time + Forecast -->
                <Card class="p-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold">Odometer Progression &amp; 12-Month Forecast</h2>
                            <p class="text-xs text-muted-foreground">
                                Service records, manual readings, and CarJam/WOF imports plotted over time.
                            </p>
                        </div>
                        <Button size="sm" variant="outline" @click="jumpToOdometerLog">
                            <Plus class="size-3.5" />
                            Add Reading
                        </Button>
                    </div>
                    <EChart v-if="analytics.timeline.length >= 1" :option="odometerChartOption" height="320px" />
                    <div v-else class="flex h-48 items-center justify-center rounded-lg border border-dashed border-border text-sm text-muted-foreground">
                        Log odometer readings or import CarJam history to chart mileage over time.
                    </div>
                </Card>

                <!-- Charts 2 & 3: Annual Distance & Annual Spend Breakdown -->
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <Card class="p-5">
                        <h2 class="mb-1 text-base font-semibold">Annual Distance Travelled</h2>
                        <p class="mb-3 text-xs text-muted-foreground">Estimated kilometres driven per calendar year.</p>
                        <EChart v-if="analytics.annual_distance.length > 0" :option="annualDistanceOption" height="280px" />
                        <div v-else class="flex h-52 items-center justify-center rounded-lg border border-dashed border-border text-xs text-muted-foreground">
                            Needs at least two odometer readings on different dates.
                        </div>
                    </Card>

                    <Card class="p-5">
                        <h2 class="mb-1 text-base font-semibold">Annual Spend Breakdown</h2>
                        <p class="mb-3 text-xs text-muted-foreground">Parts, consumables, labour, and other costs per year.</p>
                        <EChart v-if="analytics.spend_by_year.length > 0" :option="spendByYearOption" height="280px" />
                        <div v-else class="flex h-52 items-center justify-center rounded-lg border border-dashed border-border text-xs text-muted-foreground">
                            Log service invoices to view yearly spend breakdown.
                        </div>
                    </Card>
                </div>

                <!-- Charts 4 & 5: Spend by Category Donut & Spend by Workshop -->
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <Card class="p-5">
                        <h2 class="mb-1 text-base font-semibold">Spend by Category</h2>
                        <p class="mb-3 text-xs text-muted-foreground">Share of lifetime expenditure by service category.</p>
                        <EChart
                            v-if="analytics.spend_by_category.some((c) => c.total > 0)"
                            :option="spendByCategoryOption"
                            height="280px"
                        />
                        <div v-else class="flex h-52 items-center justify-center rounded-lg border border-dashed border-border text-xs text-muted-foreground">
                            No categorized spend recorded yet.
                        </div>
                    </Card>

                    <Card class="p-5">
                        <h2 class="mb-1 text-base font-semibold">Spend by Workshop</h2>
                        <p class="mb-3 text-xs text-muted-foreground">Top garages, dealerships, and DIY spend.</p>
                        <EChart
                            v-if="analytics.spend_by_workshop.some((w) => w.total > 0)"
                            :option="spendByWorkshopOption"
                            height="280px"
                        />
                        <div v-else class="flex h-52 items-center justify-center rounded-lg border border-dashed border-border text-xs text-muted-foreground">
                            No workshop spend recorded yet.
                        </div>
                    </Card>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- TAB 2: SERVICE LOGBOOK                     -->
            <!-- ========================================== -->
            <div v-if="activeTab === 'logbook'" class="space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-1 flex-col gap-2 sm:flex-row sm:items-center">
                        <div class="relative flex-1 sm:max-w-sm">
                            <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input v-model="logbookSearch" type="search" placeholder="Search work, parts, workshop, invoice..." class="pl-9" />
                        </div>
                        <Select v-model="logbookCategory" class="sm:w-52">
                            <option value="all">All Categories</option>
                            <option v-for="cat in SERVICE_CATEGORIES" :key="cat.value" :value="cat.value">
                                {{ cat.label }}
                            </option>
                        </Select>
                    </div>
                    <Link :href="serviceEventsCreate.url(vehicle.id)" class="shrink-0">
                        <Button class="w-full bg-emerald-600 text-white hover:bg-emerald-700 sm:w-auto">
                            <Plus class="size-4" />
                            Log Service Event
                        </Button>
                    </Link>
                </div>

                <Card v-if="events.length === 0" class="flex flex-col items-center justify-center p-10 text-center">
                    <Wrench class="mb-3 size-10 text-muted-foreground/50" />
                    <h3 class="text-base font-semibold">No service events yet</h3>
                    <p class="mt-1 max-w-md text-xs text-muted-foreground">
                        Log a manual service record or scan a workshop invoice with AI to start building this vehicle's complete maintenance history.
                    </p>
                    <div class="mt-4 flex flex-wrap justify-center gap-2">
                        <Link :href="serviceEventsCreate.url(vehicle.id)">
                            <Button size="sm" class="bg-emerald-600 text-white hover:bg-emerald-700">
                                <Plus class="size-4" />
                                Log Service
                            </Button>
                        </Link>
                        <Link :href="ingestionsIndex.url({ query: { vehicle_id: vehicle.id } })">
                            <Button size="sm" variant="outline">
                                <Camera class="size-4" />
                                Scan Invoice
                            </Button>
                        </Link>
                    </div>
                </Card>

                <Card v-else-if="filteredEvents.length === 0" class="p-8 text-center text-sm text-muted-foreground">
                    No service events match your search/category filter.
                </Card>

                <div v-else class="space-y-3">
                    <Link
                        v-for="ev in filteredEvents"
                        :key="ev.id"
                        :href="serviceEventsShow.url(ev.id)"
                        class="group block focus:outline-none"
                    >
                        <Card class="p-4 transition-colors hover:border-emerald-500/50">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                                            <Calendar class="size-3.5" />
                                            {{ formatNzDate(ev.serviced_at) }}
                                        </span>
                                        <span v-if="ev.odometer_km !== null" class="text-xs font-medium text-muted-foreground tabular-nums">
                                            • {{ formatKm(ev.odometer_km) }}
                                        </span>
                                        <Badge variant="outline">{{ categoryLabel(ev.category) }}</Badge>
                                        <Badge
                                            v-if="ev.recommendations && !ev.recommendations_resolved"
                                            variant="warning"
                                            class="gap-1"
                                        >
                                            <AlertTriangle class="size-3" />
                                            Open Recommendation
                                        </Badge>
                                    </div>
                                    <h3 class="text-base font-semibold group-hover:text-emerald-600 dark:group-hover:text-emerald-400">
                                        {{ ev.title }}
                                    </h3>
                                    <p class="text-xs text-muted-foreground">
                                        {{ ev.workshop?.name || ev.performed_by || 'DIY / Unspecified' }}
                                        <span v-if="ev.invoice_number"> • Inv #{{ ev.invoice_number }}</span>
                                    </p>
                                </div>

                                <div class="shrink-0 text-left sm:text-right">
                                    <p class="text-lg font-bold tabular-nums">
                                        {{ ev.total_cost !== null ? formatNzd(ev.total_cost) : '—' }}
                                    </p>
                                    <p class="text-[11px] text-muted-foreground">
                                        {{ ev.items.length }} {{ ev.items.length === 1 ? 'line item' : 'line items' }}
                                    </p>
                                </div>
                            </div>

                            <p v-if="ev.summary" class="mt-2 line-clamp-2 text-xs text-muted-foreground">
                                {{ ev.summary }}
                            </p>

                            <!-- Parts & Consumables Badges -->
                            <div v-if="ev.items.length > 0" class="mt-3 flex flex-wrap gap-1.5">
                                <Badge
                                    v-for="(item, idx) in ev.items.slice(0, 6)"
                                    :key="item.id ?? idx"
                                    variant="secondary"
                                    class="font-normal"
                                >
                                    {{ item.name }}{{ item.brand ? ` (${item.brand})` : '' }}
                                </Badge>
                                <Badge v-if="ev.items.length > 6" variant="outline">
                                    +{{ ev.items.length - 6 }} more
                                </Badge>
                            </div>

                            <!-- Attachment Thumbnails -->
                            <div v-if="ev.attachments.length > 0" class="mt-3 flex flex-wrap items-center gap-2 border-t border-border pt-3">
                                <template v-for="att in ev.attachments.slice(0, 4)" :key="att.id">
                                    <img
                                        v-if="att.has_thumbnail || att.is_image"
                                        :src="att.has_thumbnail ? attachmentsThumbnail.url(att.id) : attachmentsShow.url(att.id)"
                                        :alt="att.original_filename"
                                        class="size-10 rounded border border-border object-cover"
                                        loading="lazy"
                                    />
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 rounded border border-border bg-muted px-2 py-1 text-[11px] text-muted-foreground"
                                    >
                                        <Paperclip class="size-3" />
                                        {{ att.original_filename }}
                                    </span>
                                </template>
                                <span v-if="ev.attachments.length > 4" class="text-xs text-muted-foreground">
                                    +{{ ev.attachments.length - 4 }} more files
                                </span>
                            </div>
                        </Card>
                    </Link>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- TAB 3: ODOMETER                            -->
            <!-- ========================================== -->
            <div v-if="activeTab === 'odometer'" class="space-y-5">
                <!-- Quick Add Reading Form -->
                <Card class="p-5">
                    <h2 class="mb-3 flex items-center gap-2 text-base font-semibold">
                        <Gauge class="size-4 text-emerald-600 dark:text-emerald-400" />
                        Log Odometer Reading
                    </h2>
                    <form class="grid grid-cols-1 gap-3 sm:grid-cols-4 sm:items-end" @submit.prevent="submitOdometer">
                        <div class="space-y-1.5">
                            <Label for="odo_date">Date *</Label>
                            <Input id="odo_date" v-model="odometerForm.recorded_at" type="date" required />
                            <p v-if="odometerForm.errors.recorded_at" class="text-xs text-destructive">
                                {{ odometerForm.errors.recorded_at }}
                            </p>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="odo_km">Odometer (km) *</Label>
                            <Input
                                id="odo_km"
                                ref="odometerInputRef"
                                v-model="odometerForm.odometer_km"
                                type="number"
                                min="0"
                                max="5000000"
                                required
                                placeholder="e.g. 132450"
                            />
                            <p v-if="odometerForm.errors.odometer_km" class="text-xs text-destructive">
                                {{ odometerForm.errors.odometer_km }}
                            </p>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="odo_notes">Notes</Label>
                            <Input id="odo_notes" v-model="odometerForm.notes" placeholder="Fuel fill-up, WOF check..." />
                        </div>
                        <Button
                            type="submit"
                            :disabled="odometerForm.processing"
                            class="bg-emerald-600 text-white hover:bg-emerald-700"
                        >
                            <Plus class="size-4" />
                            {{ odometerForm.processing ? 'Saving...' : 'Add Reading' }}
                        </Button>
                    </form>
                </Card>

                <!-- Collapsible CarJam Odometer Bulk Paste Importer -->
                <Card class="overflow-hidden">
                    <button
                        type="button"
                        class="flex min-h-12 w-full items-center justify-between px-5 py-3 text-left text-sm font-semibold hover:bg-muted/40 cursor-pointer"
                        @click="importPasteOpen = !importPasteOpen"
                    >
                        <span class="inline-flex items-center gap-2">
                            <ClipboardPaste class="size-4 text-emerald-600 dark:text-emerald-400" />
                            Import More CarJam / RightCar Odometer Readings
                        </span>
                        <ChevronUp v-if="importPasteOpen" class="size-4 text-muted-foreground" />
                        <ChevronDown v-else class="size-4 text-muted-foreground" />
                    </button>

                    <div v-if="importPasteOpen" class="space-y-4 border-t border-border p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
                            <span>Copy the odometer history table from CarJam and paste below. Duplicates are skipped automatically.</span>
                            <a
                                :href="externalLinks.carjam"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                            >
                                Open {{ vehicle.plate }} on CarJam
                                <ExternalLink class="size-3.5" />
                            </a>
                        </div>

                        <Textarea
                            v-model="importPasteText"
                            rows="4"
                            placeholder="Paste CarJam text containing dates and odometer km readings..."
                        />

                        <div class="flex flex-wrap items-center gap-2">
                            <Button
                                type="button"
                                variant="secondary"
                                size="sm"
                                :disabled="importParsing || !importPasteText.trim()"
                                @click="parseCarJamOdometerText"
                            >
                                <Loader2 v-if="importParsing" class="size-4 animate-spin" />
                                <Sparkles v-else class="size-4" />
                                {{ importParsing ? 'Parsing...' : 'Parse Readings' }}
                            </Button>
                            <span v-if="importParseError" class="text-xs text-destructive">{{ importParseError }}</span>
                        </div>

                        <div v-if="importCandidates.length > 0" class="space-y-3 rounded-lg border border-border p-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-semibold">
                                    Found {{ importCandidates.length }} readings ({{ selectedImportCount }} selected)
                                </p>
                                <div class="flex gap-2">
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        @click="importCandidates.forEach((c) => (c.selected = true))"
                                    >
                                        Select All
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        @click="importCandidates.forEach((c) => (c.selected = false))"
                                    >
                                        Decline All
                                    </Button>
                                </div>
                            </div>

                            <div class="max-h-56 overflow-auto rounded border border-border">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-muted/50 text-[11px] uppercase text-muted-foreground">
                                        <tr>
                                            <th class="w-10 px-3 py-2">Keep</th>
                                            <th class="px-3 py-2">Date</th>
                                            <th class="px-3 py-2 text-right">Odometer</th>
                                            <th class="px-3 py-2">Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-border">
                                        <tr
                                            v-for="(row, i) in importCandidates"
                                            :key="`${row.date}-${row.km}-${i}`"
                                            :class="row.anomaly ? 'bg-amber-500/10' : ''"
                                        >
                                            <td class="px-3 py-1.5">
                                                <input
                                                    v-model="row.selected"
                                                    type="checkbox"
                                                    class="size-4 cursor-pointer rounded accent-emerald-600"
                                                />
                                            </td>
                                            <td class="px-3 py-1.5 tabular-nums">{{ formatNzDate(row.date) }}</td>
                                            <td class="px-3 py-1.5 text-right font-semibold tabular-nums">{{ formatKm(row.km) }}</td>
                                            <td class="px-3 py-1.5 text-muted-foreground">
                                                {{ row.notes }}
                                                <Badge v-if="row.anomaly" variant="warning" class="ml-1.5">Anomaly</Badge>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="flex justify-end">
                                <Button
                                    type="button"
                                    size="sm"
                                    :disabled="importSubmitting || selectedImportCount === 0"
                                    class="bg-emerald-600 text-white hover:bg-emerald-700"
                                    @click="submitImportedReadings"
                                >
                                    <Loader2 v-if="importSubmitting" class="size-4 animate-spin" />
                                    Import {{ selectedImportCount }} Selected Reading{{ selectedImportCount === 1 ? '' : 's' }}
                                </Button>
                            </div>
                        </div>
                    </div>
                </Card>

                <!-- Full Odometer History Table -->
                <Card class="overflow-hidden">
                    <div class="border-b border-border px-5 py-3.5">
                        <h2 class="text-base font-semibold">Odometer History ({{ odometerRowsDesc.length }})</h2>
                    </div>
                    <div v-if="odometerRowsDesc.length === 0" class="p-8 text-center text-sm text-muted-foreground">
                        No odometer readings logged yet.
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-muted/40 text-xs uppercase tracking-wider text-muted-foreground">
                                <tr class="border-b border-border">
                                    <th class="px-4 py-2.5 font-medium">Date</th>
                                    <th class="px-4 py-2.5 text-right font-medium">Odometer</th>
                                    <th class="px-4 py-2.5 text-right font-medium">Change</th>
                                    <th class="px-4 py-2.5 font-medium">Source</th>
                                    <th class="px-4 py-2.5 font-medium">Notes</th>
                                    <th class="w-16 px-4 py-2.5 text-right font-medium">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr v-for="r in odometerRowsDesc" :key="r.id" class="hover:bg-muted/30">
                                    <td class="whitespace-nowrap px-4 py-2.5 font-medium tabular-nums">
                                        {{ formatNzDate(r.date) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-right font-semibold tabular-nums">
                                        {{ formatKm(r.km) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-right text-xs tabular-nums">
                                        <span
                                            v-if="r.delta_km !== null"
                                            :class="r.delta_km < 0 ? 'font-semibold text-amber-600' : 'text-muted-foreground'"
                                        >
                                            {{ r.delta_km >= 0 ? '+' : '' }}{{ r.delta_km.toLocaleString('en-NZ') }} km
                                        </span>
                                        <span v-else class="text-muted-foreground">—</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-2.5">
                                        <Link
                                            v-if="r.service_event_id"
                                            :href="serviceEventsShow.url(r.service_event_id)"
                                            class="inline-flex"
                                        >
                                            <Badge variant="success" class="hover:underline">Service Event →</Badge>
                                        </Link>
                                        <Badge v-else :variant="r.source === 'manual' ? 'secondary' : 'outline'">
                                            {{ odometerSourceLabel(r.source) }}
                                        </Badge>
                                    </td>
                                    <td class="max-w-xs truncate px-4 py-2.5 text-xs text-muted-foreground">
                                        {{ r.notes || '—' }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right">
                                        <Button
                                            v-if="!r.service_event_id"
                                            variant="ghost"
                                            size="icon"
                                            class="text-muted-foreground hover:text-destructive"
                                            title="Delete reading"
                                            @click="deleteOdometer(r.id)"
                                        >
                                            <Trash2 class="size-4" />
                                        </Button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>

            <!-- ========================================== -->
            <!-- TAB 4: MAINTENANCE & NZ COMPLIANCE         -->
            <!-- ========================================== -->
            <div v-if="activeTab === 'compliance'" class="space-y-5">
                <!-- NZ WOF / Rego / RUC Cards -->
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-semibold">New Zealand Legal Compliance</h2>
                        <div class="flex flex-wrap gap-2">
                            <a
                                :href="vehiclesIcs.url(vehicle.id)"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-input bg-background px-3 py-1.5 text-xs font-medium shadow-xs hover:bg-accent md:min-h-8"
                            >
                                <CalendarPlus class="size-3.5" />
                                Export WOF &amp; Rego (.ics)
                            </a>
                            <Link :href="vehiclesEdit.url(vehicle.id)">
                                <Button size="sm" variant="outline">
                                    <Pencil class="size-3.5" />
                                    Update Dates / RUC
                                </Button>
                            </Link>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <!-- WOF Card -->
                        <Card class="p-4">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                    WOF / COF
                                </span>
                                <Badge :variant="complianceVariant(compliance.wof.status)" class="capitalize">
                                    {{ compliance.wof.status.replace('_', ' ') }}
                                </Badge>
                            </div>
                            <p class="mt-2 text-xl font-bold tabular-nums">
                                {{ formatNzDate(compliance.wof.expires_at) }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                <template v-if="compliance.wof.days_remaining !== null">
                                    {{
                                        compliance.wof.days_remaining < 0
                                            ? `Overdue by ${Math.abs(compliance.wof.days_remaining)} days`
                                            : `${compliance.wof.days_remaining} days remaining`
                                    }}
                                </template>
                                <template v-else>Set expiry date in Edit Vehicle</template>
                            </p>
                        </Card>

                        <!-- Rego Card -->
                        <Card class="p-4">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                    NZ Registration (Rego)
                                </span>
                                <Badge :variant="complianceVariant(compliance.rego.status)" class="capitalize">
                                    {{ compliance.rego.status.replace('_', ' ') }}
                                </Badge>
                            </div>
                            <p class="mt-2 text-xl font-bold tabular-nums">
                                {{ formatNzDate(compliance.rego.expires_at) }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                <template v-if="compliance.rego.days_remaining !== null">
                                    {{
                                        compliance.rego.days_remaining < 0
                                            ? `Overdue by ${Math.abs(compliance.rego.days_remaining)} days`
                                            : `${compliance.rego.days_remaining} days remaining`
                                    }}
                                </template>
                                <template v-else>Set expiry date in Edit Vehicle</template>
                            </p>
                        </Card>

                        <!-- RUC Card -->
                        <Card class="p-4">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                    Road User Charges (RUC)
                                </span>
                                <Badge :variant="complianceVariant(compliance.ruc.status)" class="capitalize">
                                    {{
                                        compliance.ruc.enabled
                                            ? compliance.ruc.status.replace('_', ' ')
                                            : 'Not Applicable'
                                    }}
                                </Badge>
                            </div>
                            <template v-if="compliance.ruc.enabled">
                                <p class="mt-2 text-xl font-bold tabular-nums">
                                    {{
                                        compliance.ruc.remaining_km !== null
                                            ? compliance.ruc.remaining_km <= 0
                                                ? `Overdue ${formatKm(Math.abs(compliance.ruc.remaining_km))}`
                                                : `${formatKm(compliance.ruc.remaining_km)} left`
                                            : formatKm(compliance.ruc.paid_to_km)
                                    }}
                                </p>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    Paid to {{ formatKm(compliance.ruc.paid_to_km) }}
                                    <span v-if="compliance.ruc.estimated_runout_date">
                                        • Est. runout {{ formatNzDate(compliance.ruc.estimated_runout_date) }}
                                    </span>
                                </p>
                                <p v-if="compliance.ruc.licence_number" class="mt-0.5 font-mono text-[11px] text-muted-foreground">
                                    Licence #{{ compliance.ruc.licence_number }}
                                </p>
                            </template>
                            <template v-else>
                                <p class="mt-2 text-sm font-medium text-muted-foreground">
                                    Not required for this fuel type
                                </p>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    Enable RUC tracking in Edit Vehicle for diesel, EV, or PHEV vehicles.
                                </p>
                            </template>
                        </Card>
                    </div>
                </div>

                <!-- Predictive Maintenance Schedules -->
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold">Predictive Maintenance Schedules</h2>
                            <p class="text-xs text-muted-foreground">
                                Tracks both distance and time intervals using your live driving pace.
                            </p>
                        </div>
                        <Button
                            size="sm"
                            variant="outline"
                            @click="showAddSchedule = !showAddSchedule"
                        >
                            <Plus class="size-4" />
                            {{ showAddSchedule ? 'Close Form' : 'Add Schedule' }}
                        </Button>
                    </div>

                    <!-- Add Schedule Form -->
                    <Card v-if="showAddSchedule" class="border-emerald-500/30 p-5">
                        <h3 class="mb-3 text-sm font-semibold">New Maintenance Schedule</h3>
                        <form class="space-y-4" @submit.prevent="submitSchedule">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                <div class="space-y-1.5">
                                    <Label for="sched_name">Task Name *</Label>
                                    <Input id="sched_name" v-model="scheduleForm.name" required placeholder="e.g. Transmission Fluid" />
                                    <p v-if="scheduleForm.errors.name" class="text-xs text-destructive">{{ scheduleForm.errors.name }}</p>
                                </div>

                                <div class="space-y-1.5">
                                    <Label for="sched_cat">Category *</Label>
                                    <Select id="sched_cat" v-model="scheduleForm.category">
                                        <option v-for="cat in SERVICE_CATEGORIES" :key="cat.value" :value="cat.value">
                                            {{ cat.label }}
                                        </option>
                                    </Select>
                                </div>

                                <div class="space-y-1.5">
                                    <Label for="sched_km">Interval (km)</Label>
                                    <Input id="sched_km" v-model="scheduleForm.interval_km" type="number" min="500" placeholder="15000" />
                                </div>

                                <div class="space-y-1.5">
                                    <Label for="sched_months">Interval (months)</Label>
                                    <Input id="sched_months" v-model="scheduleForm.interval_months" type="number" min="1" placeholder="12" />
                                </div>

                                <div class="space-y-1.5">
                                    <Label for="sched_last_at">Last Completed Date</Label>
                                    <Input id="sched_last_at" v-model="scheduleForm.last_completed_at" type="date" />
                                </div>

                                <div class="space-y-1.5">
                                    <Label for="sched_last_km">Last Completed Odometer (km)</Label>
                                    <Input id="sched_last_km" v-model="scheduleForm.last_completed_km" type="number" min="0" placeholder="Optional" />
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <Label for="sched_notes">Notes</Label>
                                <Input id="sched_notes" v-model="scheduleForm.notes" placeholder="Optional spec or fluid notes" />
                            </div>

                            <div class="flex justify-end gap-2">
                                <Button type="button" variant="ghost" size="sm" @click="showAddSchedule = false">Cancel</Button>
                                <Button
                                    type="submit"
                                    size="sm"
                                    :disabled="scheduleForm.processing"
                                    class="bg-emerald-600 text-white hover:bg-emerald-700"
                                >
                                    {{ scheduleForm.processing ? 'Adding...' : 'Save Schedule' }}
                                </Button>
                            </div>
                        </form>
                    </Card>

                    <!-- Schedules List -->
                    <Card v-if="schedules.length === 0" class="p-8 text-center text-sm text-muted-foreground">
                        No maintenance schedules configured yet. Click "Add Schedule" above to track recurring jobs.
                    </Card>

                    <div v-else class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <Card v-for="s in schedules" :key="s.id" class="flex flex-col justify-between gap-3 p-4">
                            <div class="space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h3 class="truncate text-sm font-semibold">{{ s.name }}</h3>
                                        <p class="text-xs text-muted-foreground">
                                            Every
                                            {{
                                                [
                                                    s.interval_km ? `${s.interval_km.toLocaleString('en-NZ')} km` : null,
                                                    s.interval_months ? `${s.interval_months} mo` : null,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' or ') || 'Custom interval'
                                            }}
                                        </p>
                                    </div>
                                    <Badge :variant="complianceVariant(s.status)" class="shrink-0 capitalize">
                                        {{ s.status.replace('_', ' ') }}
                                    </Badge>
                                </div>

                                <!-- Distance Progress Bar -->
                                <div v-if="s.interval_km" class="space-y-1">
                                    <div class="flex justify-between text-[11px] text-muted-foreground">
                                        <span>Distance</span>
                                        <span class="tabular-nums">
                                            <template v-if="s.km_remaining !== null">
                                                {{
                                                    s.km_remaining <= 0
                                                        ? `Overdue ${formatKm(Math.abs(s.km_remaining))}`
                                                        : `${formatKm(s.km_remaining)} left`
                                                }}
                                                (due {{ formatKm(s.km_due_at) }})
                                            </template>
                                            <template v-else>Not yet tracked</template>
                                        </span>
                                    </div>
                                    <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                        <div
                                            :class="['h-full rounded-full transition-all', progressBarColor(s.km_pct)]"
                                            :style="{ width: `${Math.min(100, Math.max(0, s.km_pct ?? 0))}%` }"
                                        />
                                    </div>
                                </div>

                                <!-- Time Progress Bar -->
                                <div v-if="s.interval_months" class="space-y-1">
                                    <div class="flex justify-between text-[11px] text-muted-foreground">
                                        <span>Time</span>
                                        <span class="tabular-nums">
                                            <template v-if="s.days_remaining !== null">
                                                {{
                                                    s.days_remaining < 0
                                                        ? `Overdue ${Math.abs(s.days_remaining)}d`
                                                        : `${s.days_remaining}d left`
                                                }}
                                                (due {{ formatNzDate(s.date_due_at) }})
                                            </template>
                                            <template v-else>Not yet tracked</template>
                                        </span>
                                    </div>
                                    <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                        <div
                                            :class="['h-full rounded-full transition-all', progressBarColor(s.time_pct)]"
                                            :style="{ width: `${Math.min(100, Math.max(0, s.time_pct ?? 0))}%` }"
                                        />
                                    </div>
                                </div>

                                <div class="flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-muted-foreground">
                                    <span v-if="s.last_completed_at || s.last_completed_km">
                                        Last done:
                                        {{
                                            [
                                                s.last_completed_at ? formatNzDate(s.last_completed_at) : null,
                                                s.last_completed_km ? formatKm(s.last_completed_km) : null,
                                            ]
                                                .filter(Boolean)
                                                .join(' @ ')
                                        }}
                                    </span>
                                    <span v-if="s.estimated_due_date" class="font-medium text-foreground">
                                        Est. due: {{ formatNzDate(s.estimated_due_date) }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center justify-between border-t border-border pt-2.5">
                                <Button size="sm" variant="outline" @click="openCompleteDialog(s)">
                                    <CheckCircle2 class="size-3.5 text-emerald-600" />
                                    Mark Completed
                                </Button>
                                <Button
                                    size="icon"
                                    variant="ghost"
                                    class="text-muted-foreground hover:text-destructive"
                                    title="Delete schedule"
                                    @click="deleteSchedule(s.id, s.name)"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                        </Card>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- TAB 5: SPECS & INFO                        -->
            <!-- ========================================== -->
            <div v-if="activeTab === 'specs'" class="space-y-5">
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <!-- Glovebox Quick-Specs -->
                    <Card class="p-5">
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="flex items-center gap-2 text-base font-semibold">
                                <Wrench class="size-4 text-emerald-600 dark:text-emerald-400" />
                                Glovebox Quick-Specs
                            </h2>
                            <Link :href="vehiclesEdit.url(vehicle.id)">
                                <Button size="sm" variant="outline">
                                    <Pencil class="size-3.5" />
                                    Edit
                                </Button>
                            </Link>
                        </div>

                        <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="rounded-lg bg-muted/40 p-3">
                                <dt class="text-xs text-muted-foreground">Engine Oil Grade</dt>
                                <dd class="mt-0.5 text-sm font-semibold">{{ vehicle.specs_json?.oil_grade || '—' }}</dd>
                            </div>
                            <div class="rounded-lg bg-muted/40 p-3">
                                <dt class="text-xs text-muted-foreground">Sump Capacity</dt>
                                <dd class="mt-0.5 text-sm font-semibold">{{ vehicle.specs_json?.oil_capacity || '—' }}</dd>
                            </div>
                            <div class="rounded-lg bg-muted/40 p-3">
                                <dt class="text-xs text-muted-foreground">Tyre Size</dt>
                                <dd class="mt-0.5 text-sm font-semibold">{{ vehicle.specs_json?.tyre_size || '—' }}</dd>
                            </div>
                            <div class="rounded-lg bg-muted/40 p-3">
                                <dt class="text-xs text-muted-foreground">Tyre Pressure</dt>
                                <dd class="mt-0.5 text-sm font-semibold">{{ vehicle.specs_json?.tyre_pressure || '—' }}</dd>
                            </div>
                            <div class="rounded-lg bg-muted/40 p-3">
                                <dt class="text-xs text-muted-foreground">Battery Spec</dt>
                                <dd class="mt-0.5 text-sm font-semibold">{{ vehicle.specs_json?.battery || '—' }}</dd>
                            </div>
                            <div class="rounded-lg bg-muted/40 p-3">
                                <dt class="text-xs text-muted-foreground">Wiper Blade Sizes</dt>
                                <dd class="mt-0.5 text-sm font-semibold">{{ vehicle.specs_json?.wiper_size || '—' }}</dd>
                            </div>
                        </dl>
                    </Card>

                    <!-- Registration & Identification -->
                    <Card class="p-5">
                        <h2 class="mb-4 flex items-center gap-2 text-base font-semibold">
                            <Car class="size-4 text-emerald-600 dark:text-emerald-400" />
                            Registration &amp; Identification
                        </h2>

                        <dl class="divide-y divide-border text-sm">
                            <div class="flex justify-between gap-4 py-2">
                                <dt class="text-muted-foreground">NZ Plate</dt>
                                <dd class="font-mono font-semibold">{{ vehicle.plate }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 py-2">
                                <dt class="text-muted-foreground">VIN</dt>
                                <dd class="font-mono text-xs font-medium">{{ vehicle.vin || '—' }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 py-2">
                                <dt class="text-muted-foreground">Chassis</dt>
                                <dd class="font-mono text-xs font-medium">{{ vehicle.chassis || '—' }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 py-2">
                                <dt class="text-muted-foreground">Body &amp; Transmission</dt>
                                <dd class="text-right font-medium">
                                    {{ [vehicle.body_style, vehicle.transmission].filter(Boolean).join(' • ') || '—' }}
                                </dd>
                            </div>
                            <div class="flex justify-between gap-4 py-2">
                                <dt class="text-muted-foreground">First Registered in NZ</dt>
                                <dd class="font-medium">{{ formatNzDate(vehicle.first_registered_nz_at) }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 py-2">
                                <dt class="text-muted-foreground">Purchased Date</dt>
                                <dd class="font-medium">{{ formatNzDate(vehicle.purchased_at) }}</dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex flex-wrap gap-2 border-t border-border pt-4">
                            <a
                                :href="externalLinks.carjam"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-input bg-background px-3 py-1.5 text-xs font-medium hover:bg-accent"
                            >
                                CarJam Report
                                <ExternalLink class="size-3.5" />
                            </a>
                            <a
                                :href="externalLinks.rightcar"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-input bg-background px-3 py-1.5 text-xs font-medium hover:bg-accent"
                            >
                                RightCar Safety
                                <ExternalLink class="size-3.5" />
                            </a>
                            <a
                                :href="externalLinks.nzta"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-input bg-background px-3 py-1.5 text-xs font-medium hover:bg-accent"
                            >
                                NZTA Expiry Check
                                <ExternalLink class="size-3.5" />
                            </a>
                        </div>
                    </Card>
                </div>

                <!-- Notes -->
                <Card v-if="vehicle.notes" class="p-5">
                    <h2 class="mb-2 text-base font-semibold">Vehicle Notes</h2>
                    <p class="whitespace-pre-wrap text-sm text-muted-foreground">{{ vehicle.notes }}</p>
                </Card>

                <!-- Danger Zone -->
                <Card class="border-destructive/30 p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-destructive">Danger Zone</h2>
                            <p class="text-xs text-muted-foreground">
                                Permanently delete {{ vehicle.display_name }} ({{ vehicle.plate }}) along with all service events, attachments, odometer logs, and schedules.
                            </p>
                        </div>
                        <Button variant="destructive" size="sm" class="shrink-0" @click="deleteDialogOpen = true">
                            <Trash2 class="size-4" />
                            Delete Vehicle
                        </Button>
                    </div>
                </Card>
            </div>
        </div>

        <!-- Mark Maintenance Schedule Completed Dialog -->
        <Dialog
            :open="completingSchedule !== null"
            :title="`Complete: ${completingSchedule?.name ?? ''}`"
            description="Record when this maintenance task was last completed."
            @update:open="(val) => { if (!val) completingSchedule = null; }"
        >
            <form class="space-y-4" @submit.prevent="submitCompleteSchedule">
                <div class="space-y-1.5">
                    <Label for="comp_date">Completion Date *</Label>
                    <Input id="comp_date" v-model="completeForm.completed_at" type="date" required />
                </div>
                <div class="space-y-1.5">
                    <Label for="comp_km">Odometer at Completion (km)</Label>
                    <Input id="comp_km" v-model="completeForm.completed_km" type="number" min="0" placeholder="Leave blank to use latest odometer" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <Button type="button" variant="outline" @click="completingSchedule = null">Cancel</Button>
                    <Button
                        type="submit"
                        :disabled="completeForm.processing"
                        class="bg-emerald-600 text-white hover:bg-emerald-700"
                    >
                        {{ completeForm.processing ? 'Saving...' : 'Mark Completed' }}
                    </Button>
                </div>
            </form>
        </Dialog>

        <!-- Delete Vehicle Confirmation Dialog -->
        <Dialog
            :open="deleteDialogOpen"
            title="Delete Vehicle Permanently?"
            :description="`This will remove ${vehicle.display_name} (${vehicle.plate}) and all linked service history, invoices, and odometer records. This cannot be undone.`"
            @update:open="(val) => (deleteDialogOpen = val)"
        >
            <div class="flex justify-end gap-2 pt-2">
                <Button type="button" variant="outline" @click="deleteDialogOpen = false">Cancel</Button>
                <Button variant="destructive" :disabled="deletingVehicle" @click="confirmDeleteVehicle">
                    <Loader2 v-if="deletingVehicle" class="size-4 animate-spin" />
                    {{ deletingVehicle ? 'Deleting...' : 'Yes, Delete Permanently' }}
                </Button>
            </div>
        </Dialog>
    </AppLayout>
</template>
