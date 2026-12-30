<script setup lang="ts">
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
import { SERVICE_CATEGORIES } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    Calculator,
    CheckCircle2,
    ChevronDown,
    ChevronUp,
    ExternalLink,
    Eye,
    EyeOff,
    FileText,
    Loader2,
    Plus,
    RefreshCw,
    RotateCcw,
    RotateCw,
    Save,
    Sparkles,
    Trash2,
    ZoomIn,
    ZoomOut,
} from '@lucide/vue';
import {
    commit as ingestionsCommit,
    destroy as ingestionsDestroy,
    index as ingestionsIndex,
    poll as ingestionsPoll,
    retry as ingestionsRetry,
    sourceFile as ingestionsSourceFile,
} from '@routes/ingestions';
import { show as serviceEventsShow } from '@routes/service-events';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

interface SourceFileInfo {
    index: number;
    original_name: string;
    mime_type: string;
    is_image: boolean;
}

interface ExtractedLineItem {
    item_type?: 'part' | 'consumable' | 'labour' | 'fee' | string;
    category?: string | null;
    name?: string | null;
    brand?: string | null;
    part_number?: string | null;
    specification?: string | null;
    quantity?: number | string | null;
    unit?: string | null;
    unit_cost?: number | string | null;
    total_cost?: number | string | null;
}

interface ExtractedEntryRaw {
    serviced_at?: string | null;
    odometer_km?: number | string | null;
    title?: string | null;
    category?: string | null;
    workshop_name?: string | null;
    performed_by?: string | null;
    invoice_number?: string | null;
    labour_cost?: number | string | null;
    parts_cost?: number | string | null;
    total_cost?: number | string | null;
    gst_included?: boolean | null;
    summary?: string | null;
    recommendations?: string | null;
    low_confidence_fields?: string[];
    items?: ExtractedLineItem[];
}

interface ExtractedPayload {
    confidence_level?: 'high' | 'medium' | 'low' | string;
    detected_plate?: string | null;
    entries?: ExtractedEntryRaw[];
}

interface IngestionProp {
    id: number;
    vehicle_id: number | null;
    source_type: 'invoice' | 'handwritten_logbook';
    status: 'pending' | 'processing' | 'ready_for_review' | 'committed' | 'failed';
    ai_driver: string | null;
    confidence_level: 'high' | 'medium' | 'low' | null;
    error_message: string | null;
    committed_service_event_id: number | null;
    source_files: SourceFileInfo[];
    extracted_payload: ExtractedPayload | null;
}

interface VehicleOption {
    id: number;
    plate: string;
    display_name: string;
}

interface WorkshopOption {
    id: number;
    name: string;
    type: string;
}

interface ReviewItem {
    _key: number;
    item_type: 'part' | 'consumable' | 'labour' | 'fee';
    category: string;
    name: string;
    brand: string;
    part_number: string;
    specification: string;
    quantity: string | number;
    unit: string;
    unit_cost: string | number;
    total_cost: string | number;
}

interface ReviewEntry {
    _key: number;
    expanded: boolean;
    selected: boolean;
    serviced_at: string;
    odometer_km: string | number;
    title: string;
    category: string;
    workshop_id: string | number;
    workshop_name: string;
    performed_by: string;
    invoice_number: string;
    labour_cost: string | number;
    parts_cost: string | number;
    total_cost: string | number;
    gst_included: boolean;
    summary: string;
    recommendations: string;
    low_confidence_fields: string[];
    items: ReviewItem[];
}

interface PollResponse {
    id: number;
    status: IngestionProp['status'];
    vehicle_id: number | null;
    confidence_level: IngestionProp['confidence_level'];
    error_message: string | null;
    extracted_payload: ExtractedPayload | null;
}

const props = defineProps<{
    ingestion: IngestionProp;
    vehicles: VehicleOption[];
    workshops: WorkshopOption[];
}>();

const ITEM_TYPES = [
    { value: 'part', label: 'Part' },
    { value: 'consumable', label: 'Consumable' },
    { value: 'labour', label: 'Labour' },
    { value: 'fee', label: 'Fee' },
] as const;

const VALID_CATEGORIES = new Set<string>(SERVICE_CATEGORIES.map((c) => c.value));
const VALID_ITEM_TYPES = new Set<string>(['part', 'consumable', 'labour', 'fee']);

let nextKey = 1;
const todayIso = new Date().toISOString().slice(0, 10);

function matchWorkshopId(workshopName: string | null | undefined): string | number {
    if (!workshopName) return '';
    const normalized = workshopName.trim().toLowerCase();
    if (!normalized) return '';
    const exact = props.workshops.find((w) => w.name.trim().toLowerCase() === normalized);
    return exact ? exact.id : '';
}

function normalizeEntry(raw: ExtractedEntryRaw, index: number, totalCount: number): ReviewEntry {
    const rawCat = raw.category ?? 'routine_service';
    const safeCat = VALID_CATEGORIES.has(rawCat) ? rawCat : 'routine_service';
    const matchedWorkshopId = matchWorkshopId(raw.workshop_name);

    const items: ReviewItem[] = Array.isArray(raw.items)
        ? raw.items.map((item) => {
              const safeType =
                  item.item_type && VALID_ITEM_TYPES.has(item.item_type)
                      ? (item.item_type as ReviewItem['item_type'])
                      : 'part';
              return {
                  _key: nextKey++,
                  item_type: safeType,
                  category: item.category ?? '',
                  name: item.name ?? '',
                  brand: item.brand ?? '',
                  part_number: item.part_number ?? '',
                  specification: item.specification ?? '',
                  quantity: item.quantity ?? 1,
                  unit: item.unit ?? '',
                  unit_cost: item.unit_cost ?? '',
                  total_cost: item.total_cost ?? '',
              };
          })
        : [];

    return {
        _key: nextKey++,
        expanded: totalCount <= 2 || index === 0,
        selected: true,
        serviced_at: raw.serviced_at || todayIso,
        odometer_km: raw.odometer_km ?? '',
        title: raw.title ?? '',
        category: safeCat,
        workshop_id: matchedWorkshopId,
        workshop_name: matchedWorkshopId ? '' : (raw.workshop_name ?? ''),
        performed_by: raw.performed_by ?? '',
        invoice_number: raw.invoice_number ?? '',
        labour_cost: raw.labour_cost ?? '',
        parts_cost: raw.parts_cost ?? '',
        total_cost: raw.total_cost ?? '',
        gst_included: raw.gst_included ?? true,
        summary: raw.summary ?? '',
        recommendations: raw.recommendations ?? '',
        low_confidence_fields: Array.isArray(raw.low_confidence_fields) ? raw.low_confidence_fields : [],
        items,
    };
}

function createBlankEntry(): ReviewEntry {
    return {
        _key: nextKey++,
        expanded: true,
        selected: true,
        serviced_at: todayIso,
        odometer_km: '',
        title: '',
        category: 'routine_service',
        workshop_id: '',
        workshop_name: '',
        performed_by: '',
        invoice_number: '',
        labour_cost: '',
        parts_cost: '',
        total_cost: '',
        gst_included: true,
        summary: '',
        recommendations: '',
        low_confidence_fields: [],
        items: [],
    };
}

function buildEntriesFromPayload(payload: ExtractedPayload | null): ReviewEntry[] {
    const rawEntries = payload?.entries;
    if (Array.isArray(rawEntries) && rawEntries.length > 0) {
        return rawEntries.map((raw, idx) => normalizeEntry(raw, idx, rawEntries.length));
    }
    return [createBlankEntry()];
}

// Live ingestion state (updated via polling or prop refresh)
const liveStatus = ref<IngestionProp['status']>(props.ingestion.status);
const liveConfidence = ref<IngestionProp['confidence_level']>(props.ingestion.confidence_level);
const liveError = ref<string | null>(props.ingestion.error_message);
const detectedPlate = ref<string | null>(props.ingestion.extracted_payload?.detected_plate ?? null);
const liveCommittedEventId = ref<number | null>(props.ingestion.committed_service_event_id);

const form = useForm({
    vehicle_id: (props.ingestion.vehicle_id ?? '') as string | number,
    attach_source_files: true,
    entries: buildEntriesFromPayload(props.ingestion.extracted_payload),
});

// Source document viewer state
const activePage = ref(0);
const zoomLevel = ref(100);
const rotationDeg = ref(0);
const mobileViewerOpen = ref(true);

const activeFile = computed<SourceFileInfo | null>(() => {
    return props.ingestion.source_files[activePage.value] ?? props.ingestion.source_files[0] ?? null;
});

const activeFileUrl = computed(() => {
    if (!activeFile.value) return '';
    return ingestionsSourceFile.url([props.ingestion.id, activeFile.value.index]);
});

function selectPage(idx: number) {
    activePage.value = idx;
    zoomLevel.value = 100;
    rotationDeg.value = 0;
}

function zoomIn() {
    zoomLevel.value = Math.min(300, zoomLevel.value + 25);
}

function zoomOut() {
    zoomLevel.value = Math.max(50, zoomLevel.value - 25);
}

function rotateRight() {
    rotationDeg.value = (rotationDeg.value + 90) % 360;
}

function resetView() {
    zoomLevel.value = 100;
    rotationDeg.value = 0;
}

const isPollingStatus = computed(() => liveStatus.value === 'pending' || liveStatus.value === 'processing');
const isCommitted = computed(() => liveStatus.value === 'committed');

const selectedCount = computed(() => form.entries.filter((e) => e.selected).length);
const hasValidationErrors = computed(() => Object.keys(form.errors).length > 0);

const matchedVehicleFromPlate = computed(() => {
    if (!detectedPlate.value) return null;
    const normalized = detectedPlate.value.replace(/[^A-Z0-9]/gi, '').toUpperCase();
    return props.vehicles.find((v) => v.plate.replace(/[^A-Z0-9]/gi, '').toUpperCase() === normalized) ?? null;
});

// Polling loop
let pollTimer: ReturnType<typeof setInterval> | null = null;

function stopPolling() {
    if (pollTimer !== null) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
}

async function fetchPollStatus() {
    try {
        const res = await fetch(ingestionsPoll.url(props.ingestion.id), {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });
        if (!res.ok) return;
        const data = (await res.json()) as PollResponse;

        liveStatus.value = data.status;
        liveConfidence.value = data.confidence_level;
        liveError.value = data.error_message;

        if (data.status !== 'pending' && data.status !== 'processing') {
            stopPolling();
            detectedPlate.value = data.extracted_payload?.detected_plate ?? null;
            if (form.vehicle_id === '' && data.vehicle_id) {
                form.vehicle_id = data.vehicle_id;
            }
            form.entries = buildEntriesFromPayload(data.extracted_payload);
        }
    } catch {
        // Ignore transient network hiccups; next poll tick will retry
    }
}

function startPollingIfNeeded() {
    stopPolling();
    if (liveStatus.value === 'pending' || liveStatus.value === 'processing') {
        pollTimer = setInterval(fetchPollStatus, 2000);
    }
}

// Keep in sync when Inertia reloads props (e.g. after Retry Extraction)
watch(
    () => props.ingestion,
    (updated) => {
        liveStatus.value = updated.status;
        liveConfidence.value = updated.confidence_level;
        liveError.value = updated.error_message;
        liveCommittedEventId.value = updated.committed_service_event_id;
        detectedPlate.value = updated.extracted_payload?.detected_plate ?? null;

        if (updated.vehicle_id && form.vehicle_id === '') {
            form.vehicle_id = updated.vehicle_id;
        }
        if (updated.status !== 'pending' && updated.status !== 'processing') {
            form.entries = buildEntriesFromPayload(updated.extracted_payload);
        }
        startPollingIfNeeded();
    },
);

onMounted(() => {
    startPollingIfNeeded();
});

onUnmounted(() => {
    stopPolling();
});

// Retry & Discard actions
const retrying = ref(false);
function handleRetry() {
    retrying.value = true;
    router.post(
        ingestionsRetry.url(props.ingestion.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                retrying.value = false;
            },
        },
    );
}

const discardDialogOpen = ref(false);
const discarding = ref(false);
function confirmDiscard() {
    discarding.value = true;
    router.delete(ingestionsDestroy.url(props.ingestion.id), {
        onFinish: () => {
            discarding.value = false;
            discardDialogOpen.value = false;
        },
    });
}

// Entry helpers
function isLowConfidence(entry: ReviewEntry, field: string): boolean {
    return entry.low_confidence_fields.includes(field);
}

function lowConfInputClass(entry: ReviewEntry, field: string): string {
    return isLowConfidence(entry, field)
        ? 'border-amber-500/80 bg-amber-500/5 focus-visible:ring-amber-500'
        : '';
}

function addManualEntry() {
    form.entries.push(createBlankEntry());
}

function removeEntry(index: number) {
    if (form.entries.length <= 1) return;
    form.entries.splice(index, 1);
}

function addItemToEntry(entry: ReviewEntry) {
    entry.items.push({
        _key: nextKey++,
        item_type: 'part',
        category: '',
        name: '',
        brand: '',
        part_number: '',
        specification: '',
        quantity: 1,
        unit: 'each',
        unit_cost: '',
        total_cost: '',
    });
}

function removeItemFromEntry(entry: ReviewEntry, itemIndex: number) {
    entry.items.splice(itemIndex, 1);
}

function recalcItemTotal(item: ReviewItem) {
    const qty = Number.parseFloat(String(item.quantity));
    const unit = Number.parseFloat(String(item.unit_cost));
    if (!Number.isNaN(qty) && !Number.isNaN(unit)) {
        item.total_cost = (qty * unit).toFixed(2);
    }
}

function autoSumEntryCosts(entry: ReviewEntry) {
    if (entry.items.length === 0) {
        const labour = Number.parseFloat(String(entry.labour_cost)) || 0;
        const parts = Number.parseFloat(String(entry.parts_cost)) || 0;
        if (labour > 0 || parts > 0) {
            entry.total_cost = (labour + parts).toFixed(2);
        }
        return;
    }

    let labour = 0;
    let parts = 0;
    let fees = 0;

    for (const item of entry.items) {
        const qty = Number.parseFloat(String(item.quantity)) || 1;
        const unitCost = Number.parseFloat(String(item.unit_cost));
        const lineTotal =
            item.total_cost !== '' && item.total_cost !== null && item.total_cost !== undefined
                ? Number.parseFloat(String(item.total_cost))
                : !Number.isNaN(unitCost)
                  ? qty * unitCost
                  : 0;

        if (Number.isNaN(lineTotal)) continue;

        if (item.item_type === 'labour') {
            labour += lineTotal;
        } else if (item.item_type === 'fee') {
            fees += lineTotal;
        } else {
            parts += lineTotal;
        }
    }

    if (labour > 0) entry.labour_cost = labour.toFixed(2);
    if (parts > 0) entry.parts_cost = parts.toFixed(2);
    const total = labour + parts + fees;
    if (total > 0) entry.total_cost = total.toFixed(2);
}

function nullableNumber(val: string | number | null | undefined): number | null {
    if (val === '' || val === null || val === undefined) return null;
    const n = Number(val);
    return Number.isNaN(n) ? null : n;
}

function submitCommit() {
    if (selectedCount.value === 0 || form.vehicle_id === '') return;

    form.transform((data) => ({
        vehicle_id: Number(data.vehicle_id),
        attach_source_files: Boolean(data.attach_source_files),
        entries: data.entries
            .filter((e) => e.selected)
            .map((e) => ({
                selected: true,
                serviced_at: e.serviced_at,
                odometer_km: nullableNumber(e.odometer_km),
                title: e.title.trim(),
                category: e.category,
                workshop_id: e.workshop_id === '' ? null : Number(e.workshop_id),
                workshop_name: e.workshop_id === '' ? e.workshop_name.trim() || null : null,
                performed_by: e.performed_by.trim() || null,
                invoice_number: e.invoice_number.trim() || null,
                labour_cost: nullableNumber(e.labour_cost),
                parts_cost: nullableNumber(e.parts_cost),
                total_cost: nullableNumber(e.total_cost),
                gst_included: Boolean(e.gst_included),
                summary: e.summary.trim() || null,
                recommendations: e.recommendations.trim() || null,
                items: e.items
                    .filter((item) => item.name.trim() !== '')
                    .map((item) => ({
                        item_type: item.item_type,
                        category: item.category || null,
                        name: item.name.trim(),
                        brand: item.brand.trim() || null,
                        part_number: item.part_number.trim() || null,
                        specification: item.specification.trim() || null,
                        quantity: nullableNumber(item.quantity) ?? 1,
                        unit: item.unit.trim() || null,
                        unit_cost: nullableNumber(item.unit_cost),
                        total_cost: nullableNumber(item.total_cost),
                    })),
            })),
    })).post(ingestionsCommit.url(props.ingestion.id));
}

const statusBadge = computed(() => {
    switch (liveStatus.value) {
        case 'pending':
            return { label: 'Queued', variant: 'secondary' as const };
        case 'processing':
            return { label: 'Extracting with AI...', variant: 'warning' as const };
        case 'ready_for_review':
            return { label: 'Ready to Review', variant: 'warning' as const };
        case 'committed':
            return { label: 'Committed', variant: 'success' as const };
        case 'failed':
            return { label: 'Extraction Failed', variant: 'destructive' as const };
        default:
            return { label: liveStatus.value, variant: 'outline' as const };
    }
});

const confidenceBadge = computed(() => {
    if (!liveConfidence.value) return null;
    if (liveConfidence.value === 'high') return { label: 'High confidence', variant: 'success' as const };
    if (liveConfidence.value === 'medium') return { label: 'Medium confidence', variant: 'warning' as const };
    return { label: 'Low confidence', variant: 'outline' as const };
});
</script>

<template>
    <Head :title="`Review Scan #${ingestion.id}`" />

    <AppLayout>
        <div class="min-w-0 space-y-5">
            <!-- Top Header Bar -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0 space-y-1.5">
                    <Link
                        :href="ingestionsIndex.url()"
                        class="inline-flex min-h-9 items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        <ArrowLeft class="size-4" />
                        Back to Scan Hub
                    </Link>

                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-bold tracking-tight">Review Scan #{{ ingestion.id }}</h1>
                        <Badge :variant="statusBadge.variant" class="gap-1">
                            <Loader2 v-if="isPollingStatus" class="size-3 animate-spin" />
                            {{ statusBadge.label }}
                        </Badge>
                        <Badge variant="secondary">
                            {{ ingestion.source_type === 'handwritten_logbook' ? 'Handwritten Logbook' : 'Garage Invoice' }}
                        </Badge>
                        <Badge v-if="confidenceBadge" :variant="confidenceBadge.variant">
                            {{ confidenceBadge.label }}
                        </Badge>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <Button
                        v-if="!isCommitted"
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="retrying || isPollingStatus"
                        @click="handleRetry"
                    >
                        <RefreshCw :class="['size-3.5', retrying || isPollingStatus ? 'animate-spin' : '']" />
                        Retry Extraction
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                        @click="discardDialogOpen = true"
                    >
                        <Trash2 class="size-3.5" />
                        Discard
                    </Button>
                </div>
            </div>

            <!-- Committed Banner -->
            <div
                v-if="isCommitted"
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200"
            >
                <div class="flex items-center gap-2">
                    <CheckCircle2 class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                    <span>This scan has already been committed to the service logbook.</span>
                </div>
                <Link v-if="liveCommittedEventId" :href="serviceEventsShow.url(liveCommittedEventId)">
                    <Button size="sm" variant="outline">
                        <ExternalLink class="size-3.5" />
                        View Service Entry
                    </Button>
                </Link>
            </div>

            <!-- Live Polling Progress Banner -->
            <Card
                v-if="isPollingStatus"
                class="flex flex-col items-center justify-center gap-3 border-emerald-500/30 bg-emerald-500/5 px-6 py-8 text-center"
            >
                <Loader2 class="size-8 animate-spin text-emerald-600 dark:text-emerald-400" />
                <div class="space-y-1">
                    <p class="text-base font-semibold">
                        {{ liveStatus === 'pending' ? 'Queued for AI Vision extraction...' : 'Reading your document...' }}
                    </p>
                    <p class="max-w-md text-xs text-muted-foreground">
                        Extracting NZ dates, odometer readings, workshop details, GST costs, and itemized parts.
                        This page updates automatically as soon as extraction completes.
                    </p>
                </div>
            </Card>

            <!-- Info / Error Message Banner -->
            <div
                v-if="liveError && !isPollingStatus"
                :class="[
                    'flex items-start gap-2.5 rounded-xl border px-4 py-3 text-sm',
                    liveStatus === 'failed'
                        ? 'border-destructive/40 bg-destructive/10 text-destructive'
                        : 'border-amber-500/40 bg-amber-500/10 text-amber-900 dark:text-amber-200',
                ]"
            >
                <AlertCircle class="mt-0.5 size-4 shrink-0" />
                <div class="min-w-0">
                    <p class="font-medium">
                        {{ liveStatus === 'failed' ? 'Automatic extraction encountered an issue' : 'Review Notice' }}
                    </p>
                    <p class="mt-0.5 text-xs opacity-90">{{ liveError }}</p>
                </div>
            </div>

            <!-- Mobile Collapsible Viewer Toggle -->
            <div class="lg:hidden">
                <Button
                    type="button"
                    variant="outline"
                    class="w-full justify-between"
                    @click="mobileViewerOpen = !mobileViewerOpen"
                >
                    <span class="inline-flex items-center gap-2">
                        <Eye v-if="!mobileViewerOpen" class="size-4" />
                        <EyeOff v-else class="size-4" />
                        {{ mobileViewerOpen ? 'Hide' : 'Show' }} Source Document ({{ ingestion.source_files.length }}
                        {{ ingestion.source_files.length === 1 ? 'page' : 'pages' }})
                    </span>
                    <ChevronUp v-if="mobileViewerOpen" class="size-4" />
                    <ChevronDown v-else class="size-4" />
                </Button>
            </div>

            <!-- Split-Screen Layout -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
                <!-- LEFT PANE: Source Photo / PDF Viewer -->
                <div
                    :class="[
                        'min-w-0 lg:sticky lg:top-6 lg:col-span-5',
                        mobileViewerOpen ? 'block' : 'hidden lg:block',
                    ]"
                >
                    <Card class="overflow-hidden">
                        <!-- Multi-Page Tabs -->
                        <div
                            v-if="ingestion.source_files.length > 1"
                            class="flex items-center gap-1 overflow-x-auto border-b border-border bg-muted/40 px-3 py-2"
                        >
                            <button
                                v-for="(file, idx) in ingestion.source_files"
                                :key="file.index"
                                type="button"
                                :class="[
                                    'min-h-9 shrink-0 rounded-md px-3 py-1 text-xs font-medium transition-colors cursor-pointer md:min-h-7',
                                    activePage === idx
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-muted-foreground hover:bg-accent hover:text-foreground',
                                ]"
                                @click="selectPage(idx)"
                            >
                                Page {{ idx + 1 }}
                            </button>
                        </div>

                        <!-- Zoom & Rotate Toolbar -->
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border px-3 py-2">
                            <span class="max-w-40 truncate text-xs font-medium text-muted-foreground">
                                {{ activeFile?.original_name ?? 'No source file' }}
                            </span>

                            <div class="flex flex-wrap items-center gap-1">
                                <template v-if="activeFile?.is_image">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        title="Zoom out"
                                        :disabled="zoomLevel <= 50"
                                        @click="zoomOut"
                                    >
                                        <ZoomOut class="size-4" />
                                    </Button>
                                    <span class="min-w-11 text-center text-xs font-medium tabular-nums">
                                        {{ zoomLevel }}%
                                    </span>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        title="Zoom in"
                                        :disabled="zoomLevel >= 300"
                                        @click="zoomIn"
                                    >
                                        <ZoomIn class="size-4" />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        title="Rotate 90° clockwise"
                                        @click="rotateRight"
                                    >
                                        <RotateCw class="size-4" />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-8 w-8"
                                        title="Reset zoom & rotation"
                                        @click="resetView"
                                    >
                                        <RotateCcw class="size-4" />
                                    </Button>
                                </template>

                                <a
                                    v-if="activeFile"
                                    :href="activeFileUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground"
                                    title="Open original in new tab"
                                >
                                    <ExternalLink class="size-4" />
                                </a>
                            </div>
                        </div>

                        <!-- Viewport -->
                        <div class="max-h-[65dvh] overflow-auto bg-neutral-950/90 p-3 lg:max-h-[76dvh]">
                            <template v-if="activeFile">
                                <div
                                    v-if="activeFile.is_image"
                                    class="flex min-h-64 items-center justify-center overflow-auto"
                                >
                                    <img
                                        :src="activeFileUrl"
                                        :alt="activeFile.original_name"
                                        :style="{
                                            transform: `scale(${zoomLevel / 100}) rotate(${rotationDeg}deg)`,
                                            transformOrigin: 'center center',
                                        }"
                                        class="max-w-full rounded transition-transform duration-150"
                                    />
                                </div>

                                <div v-else class="space-y-3">
                                    <iframe
                                        :src="activeFileUrl"
                                        class="h-[60dvh] w-full rounded bg-white"
                                        title="Scanned PDF preview"
                                    />
                                    <div class="flex items-center justify-between rounded-md bg-muted/20 px-3 py-2 text-xs text-neutral-300">
                                        <span class="inline-flex items-center gap-1.5">
                                            <FileText class="size-3.5" />
                                            PDF Document
                                        </span>
                                        <a
                                            :href="activeFileUrl"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="font-medium text-emerald-400 hover:underline"
                                        >
                                            Open PDF in full tab
                                        </a>
                                    </div>
                                </div>
                            </template>

                            <div
                                v-else
                                class="flex h-48 items-center justify-center text-sm text-neutral-400"
                            >
                                No source files attached to this scan.
                            </div>
                        </div>
                    </Card>
                </div>

                <!-- RIGHT PANE: Editable Multi-Entry Review Form -->
                <div class="min-w-0 space-y-5 lg:col-span-7">
                    <!-- Validation errors -->
                    <div
                        v-if="hasValidationErrors"
                        class="rounded-lg border border-destructive/40 bg-destructive/10 px-4 py-3 text-sm text-destructive"
                    >
                        <p class="font-medium">Please fix the following before committing:</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                            <li v-for="(msg, field) in form.errors" :key="field">{{ msg }}</li>
                        </ul>
                    </div>

                    <form class="space-y-5" @submit.prevent="submitCommit">
                        <!-- Vehicle & Attachment Settings -->
                        <Card class="p-4 sm:p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-base font-semibold">Target Vehicle & Attachments</h2>
                                <Badge
                                    v-if="detectedPlate"
                                    :variant="matchedVehicleFromPlate ? 'success' : 'warning'"
                                    class="font-mono text-xs"
                                >
                                    Detected plate: {{ detectedPlate }}
                                </Badge>
                            </div>

                            <div class="space-y-1.5">
                                <Label for="review_vehicle_id">Assign to Vehicle *</Label>
                                <Select
                                    id="review_vehicle_id"
                                    v-model="form.vehicle_id"
                                    required
                                    :disabled="isCommitted"
                                >
                                    <option value="">— Select a vehicle —</option>
                                    <option v-for="v in vehicles" :key="v.id" :value="v.id">
                                        {{ v.plate }} — {{ v.display_name }}
                                    </option>
                                </Select>
                                <p v-if="form.errors.vehicle_id" class="text-xs text-destructive">
                                    {{ form.errors.vehicle_id }}
                                </p>
                            </div>

                            <label class="inline-flex min-h-9 cursor-pointer items-center gap-2.5 text-sm">
                                <input
                                    v-model="form.attach_source_files"
                                    type="checkbox"
                                    :disabled="isCommitted"
                                    class="size-4 rounded border-input accent-emerald-600"
                                />
                                <span>
                                    Attach scanned
                                    {{ ingestion.source_type === 'handwritten_logbook' ? 'logbook photo(s)' : 'invoice file(s)' }}
                                    to created service {{ selectedCount === 1 ? 'entry' : 'entries' }}
                                </span>
                            </label>
                        </Card>

                        <!-- Multi-Entry Section Header -->
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-base font-semibold">
                                    Extracted Service {{ form.entries.length === 1 ? 'Entry' : 'Entries' }}
                                </h2>
                                <p class="text-xs text-muted-foreground">
                                    {{ selectedCount }} of {{ form.entries.length }} selected to commit.
                                    Fields highlighted in amber should be double-checked against the photo.
                                </p>
                            </div>
                            <Button
                                v-if="!isCommitted"
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="addManualEntry"
                            >
                                <Plus class="size-4" />
                                Add Entry
                            </Button>
                        </div>

                        <!-- Entry Cards -->
                        <div class="space-y-4">
                            <Card
                                v-for="(entry, entryIdx) in form.entries"
                                :key="entry._key"
                                :class="[
                                    'overflow-hidden transition-opacity',
                                    !entry.selected ? 'opacity-60' : '',
                                ]"
                            >
                                <!-- Entry Card Header -->
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border bg-muted/35 px-4 py-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <input
                                            v-model="entry.selected"
                                            type="checkbox"
                                            :disabled="isCommitted"
                                            class="size-4 shrink-0 rounded border-input accent-emerald-600 cursor-pointer"
                                            :aria-label="`Select entry ${entryIdx + 1}`"
                                        />
                                        <button
                                            type="button"
                                            class="min-w-0 text-left cursor-pointer"
                                            @click="entry.expanded = !entry.expanded"
                                        >
                                            <div class="flex flex-wrap items-center gap-2">
                                                <Badge variant="outline">#{{ entryIdx + 1 }}</Badge>
                                                <span class="truncate text-sm font-semibold">
                                                    {{ entry.title || 'Untitled service entry' }}
                                                </span>
                                                <Badge
                                                    v-if="entry.low_confidence_fields.length > 0"
                                                    variant="warning"
                                                    class="gap-1 text-[11px]"
                                                >
                                                    <AlertTriangle class="size-3" />
                                                    {{ entry.low_confidence_fields.length }} to check
                                                </Badge>
                                            </div>
                                            <p class="mt-0.5 text-xs text-muted-foreground">
                                                {{ formatNzDate(entry.serviced_at) }}
                                                <span v-if="entry.odometer_km !== ''">
                                                    · {{ formatKm(entry.odometer_km) }}
                                                </span>
                                                <span v-if="entry.total_cost !== ''">
                                                    · {{ formatNzd(entry.total_cost) }}
                                                </span>
                                            </p>
                                        </button>
                                    </div>

                                    <div class="flex items-center gap-1">
                                        <Button
                                            v-if="form.entries.length > 1 && !isCommitted"
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-8 w-8 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                            title="Remove entry"
                                            @click="removeEntry(entryIdx)"
                                        >
                                            <Trash2 class="size-4" />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-8 w-8"
                                            :aria-label="entry.expanded ? 'Collapse entry' : 'Expand entry'"
                                            @click="entry.expanded = !entry.expanded"
                                        >
                                            <ChevronUp v-if="entry.expanded" class="size-4" />
                                            <ChevronDown v-else class="size-4" />
                                        </Button>
                                    </div>
                                </div>

                                <!-- Entry Card Body -->
                                <div v-if="entry.expanded" class="space-y-4 p-4 sm:p-5">
                                    <!-- Core Fields -->
                                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between gap-1">
                                                <Label class="text-xs">Service Date *</Label>
                                                <Badge
                                                    v-if="isLowConfidence(entry, 'serviced_at')"
                                                    variant="warning"
                                                    class="px-1.5 py-0 text-[10px]"
                                                >
                                                    Check
                                                </Badge>
                                            </div>
                                            <Input
                                                v-model="entry.serviced_at"
                                                type="date"
                                                :required="entry.selected"
                                                :disabled="isCommitted"
                                                :class="lowConfInputClass(entry, 'serviced_at')"
                                            />
                                        </div>

                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between gap-1">
                                                <Label class="text-xs">Odometer (km)</Label>
                                                <Badge
                                                    v-if="isLowConfidence(entry, 'odometer_km')"
                                                    variant="warning"
                                                    class="px-1.5 py-0 text-[10px]"
                                                >
                                                    Check
                                                </Badge>
                                            </div>
                                            <Input
                                                v-model="entry.odometer_km"
                                                type="number"
                                                inputmode="numeric"
                                                min="0"
                                                max="5000000"
                                                placeholder="e.g. 124500"
                                                :disabled="isCommitted"
                                                :class="lowConfInputClass(entry, 'odometer_km')"
                                            />
                                        </div>

                                        <div class="space-y-1 sm:col-span-2">
                                            <div class="flex items-center justify-between gap-1">
                                                <Label class="text-xs">Service Title *</Label>
                                                <Badge
                                                    v-if="isLowConfidence(entry, 'title')"
                                                    variant="warning"
                                                    class="px-1.5 py-0 text-[10px]"
                                                >
                                                    Check
                                                </Badge>
                                            </div>
                                            <Input
                                                v-model="entry.title"
                                                type="text"
                                                :required="entry.selected"
                                                maxlength="200"
                                                placeholder="e.g. Oil & Filter Service"
                                                :disabled="isCommitted"
                                                :class="lowConfInputClass(entry, 'title')"
                                            />
                                        </div>

                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between gap-1">
                                                <Label class="text-xs">Category *</Label>
                                                <Badge
                                                    v-if="isLowConfidence(entry, 'category')"
                                                    variant="warning"
                                                    class="px-1.5 py-0 text-[10px]"
                                                >
                                                    Check
                                                </Badge>
                                            </div>
                                            <Select
                                                v-model="entry.category"
                                                :disabled="isCommitted"
                                                :class="lowConfInputClass(entry, 'category')"
                                            >
                                                <option
                                                    v-for="cat in SERVICE_CATEGORIES"
                                                    :key="cat.value"
                                                    :value="cat.value"
                                                >
                                                    {{ cat.label }}
                                                </option>
                                            </Select>
                                        </div>

                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between gap-1">
                                                <Label class="text-xs">Invoice / Job #</Label>
                                                <Badge
                                                    v-if="isLowConfidence(entry, 'invoice_number')"
                                                    variant="warning"
                                                    class="px-1.5 py-0 text-[10px]"
                                                >
                                                    Check
                                                </Badge>
                                            </div>
                                            <Input
                                                v-model="entry.invoice_number"
                                                type="text"
                                                maxlength="80"
                                                :disabled="isCommitted"
                                                :class="lowConfInputClass(entry, 'invoice_number')"
                                            />
                                        </div>

                                        <div class="space-y-1">
                                            <Label class="text-xs">Matched Workshop</Label>
                                            <Select v-model="entry.workshop_id" :disabled="isCommitted">
                                                <option value="">— Use name below / auto-create —</option>
                                                <option v-for="w in workshops" :key="w.id" :value="w.id">
                                                    {{ w.name }}
                                                </option>
                                            </Select>
                                        </div>

                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between gap-1">
                                                <Label class="text-xs">Workshop Name (New / DIY)</Label>
                                                <Badge
                                                    v-if="isLowConfidence(entry, 'workshop_name')"
                                                    variant="warning"
                                                    class="px-1.5 py-0 text-[10px]"
                                                >
                                                    Check
                                                </Badge>
                                            </div>
                                            <Input
                                                v-model="entry.workshop_name"
                                                type="text"
                                                maxlength="150"
                                                :disabled="isCommitted || entry.workshop_id !== ''"
                                                placeholder="Garage name or DIY"
                                                :class="lowConfInputClass(entry, 'workshop_name')"
                                            />
                                        </div>

                                        <div class="space-y-1 sm:col-span-2">
                                            <div class="flex items-center justify-between gap-1">
                                                <Label class="text-xs">Performed By</Label>
                                                <Badge
                                                    v-if="isLowConfidence(entry, 'performed_by')"
                                                    variant="warning"
                                                    class="px-1.5 py-0 text-[10px]"
                                                >
                                                    Check
                                                </Badge>
                                            </div>
                                            <Input
                                                v-model="entry.performed_by"
                                                type="text"
                                                maxlength="150"
                                                :disabled="isCommitted"
                                                :class="lowConfInputClass(entry, 'performed_by')"
                                            />
                                        </div>
                                    </div>

                                    <!-- Costs -->
                                    <div class="rounded-lg border border-border bg-muted/20 p-3.5 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                                <Calculator class="size-3.5" />
                                                Costs (NZD)
                                            </span>
                                            <Button
                                                v-if="!isCommitted"
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                @click="autoSumEntryCosts(entry)"
                                            >
                                                <Sparkles class="size-3" />
                                                Auto-sum
                                            </Button>
                                        </div>

                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                            <div class="space-y-1">
                                                <div class="flex items-center justify-between gap-1">
                                                    <Label class="text-xs">Labour ($)</Label>
                                                    <Badge
                                                        v-if="isLowConfidence(entry, 'labour_cost')"
                                                        variant="warning"
                                                        class="px-1.5 py-0 text-[10px]"
                                                    >
                                                        Check
                                                    </Badge>
                                                </div>
                                                <Input
                                                    v-model="entry.labour_cost"
                                                    type="number"
                                                    inputmode="decimal"
                                                    step="0.01"
                                                    min="0"
                                                    :disabled="isCommitted"
                                                    :class="lowConfInputClass(entry, 'labour_cost')"
                                                />
                                            </div>

                                            <div class="space-y-1">
                                                <div class="flex items-center justify-between gap-1">
                                                    <Label class="text-xs">Parts ($)</Label>
                                                    <Badge
                                                        v-if="isLowConfidence(entry, 'parts_cost')"
                                                        variant="warning"
                                                        class="px-1.5 py-0 text-[10px]"
                                                    >
                                                        Check
                                                    </Badge>
                                                </div>
                                                <Input
                                                    v-model="entry.parts_cost"
                                                    type="number"
                                                    inputmode="decimal"
                                                    step="0.01"
                                                    min="0"
                                                    :disabled="isCommitted"
                                                    :class="lowConfInputClass(entry, 'parts_cost')"
                                                />
                                            </div>

                                            <div class="space-y-1">
                                                <div class="flex items-center justify-between gap-1">
                                                    <Label class="text-xs">Total ($)</Label>
                                                    <Badge
                                                        v-if="isLowConfidence(entry, 'total_cost')"
                                                        variant="warning"
                                                        class="px-1.5 py-0 text-[10px]"
                                                    >
                                                        Check
                                                    </Badge>
                                                </div>
                                                <Input
                                                    v-model="entry.total_cost"
                                                    type="number"
                                                    inputmode="decimal"
                                                    step="0.01"
                                                    min="0"
                                                    :disabled="isCommitted"
                                                    :class="lowConfInputClass(entry, 'total_cost')"
                                                />
                                            </div>
                                        </div>

                                        <label class="inline-flex min-h-8 cursor-pointer items-center gap-2 text-xs font-medium">
                                            <input
                                                v-model="entry.gst_included"
                                                type="checkbox"
                                                :disabled="isCommitted"
                                                class="size-4 rounded border-input accent-emerald-600"
                                            />
                                            <span>NZ 15% GST included</span>
                                        </label>
                                    </div>

                                    <!-- Summary & Recommendations -->
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between gap-1">
                                                <Label class="text-xs">Summary</Label>
                                                <Badge
                                                    v-if="isLowConfidence(entry, 'summary')"
                                                    variant="warning"
                                                    class="px-1.5 py-0 text-[10px]"
                                                >
                                                    Check
                                                </Badge>
                                            </div>
                                            <Textarea
                                                v-model="entry.summary"
                                                rows="3"
                                                :disabled="isCommitted"
                                                :class="lowConfInputClass(entry, 'summary')"
                                            />
                                        </div>
                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between gap-1">
                                                <Label class="text-xs">Mechanic Recommendations</Label>
                                                <Badge
                                                    v-if="isLowConfidence(entry, 'recommendations')"
                                                    variant="warning"
                                                    class="px-1.5 py-0 text-[10px]"
                                                >
                                                    Check
                                                </Badge>
                                            </div>
                                            <Textarea
                                                v-model="entry.recommendations"
                                                rows="3"
                                                :disabled="isCommitted"
                                                :class="lowConfInputClass(entry, 'recommendations')"
                                            />
                                        </div>
                                    </div>

                                    <!-- Editable Line Items -->
                                    <div class="space-y-2.5 border-t border-border pt-3.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                                                Parts & Consumables ({{ entry.items.length }})
                                            </span>
                                            <Button
                                                v-if="!isCommitted"
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                @click="addItemToEntry(entry)"
                                            >
                                                <Plus class="size-3.5" />
                                                Add Item
                                            </Button>
                                        </div>

                                        <div
                                            v-if="entry.items.length === 0"
                                            class="rounded-md border border-dashed border-border px-3 py-4 text-center text-xs text-muted-foreground"
                                        >
                                            No line items extracted for this entry.
                                        </div>

                                        <div v-else class="space-y-2.5">
                                            <div
                                                v-for="(item, itemIdx) in entry.items"
                                                :key="item._key"
                                                class="rounded-lg border border-border bg-muted/20 p-3 space-y-2.5"
                                            >
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-xs font-medium text-muted-foreground">
                                                        Line #{{ itemIdx + 1 }}
                                                    </span>
                                                    <Button
                                                        v-if="!isCommitted"
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        class="h-7 px-2 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                                        @click="removeItemFromEntry(entry, itemIdx)"
                                                    >
                                                        <Trash2 class="size-3.5" />
                                                    </Button>
                                                </div>

                                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                                                    <div class="sm:col-span-4">
                                                        <Select v-model="item.item_type" :disabled="isCommitted">
                                                            <option
                                                                v-for="t in ITEM_TYPES"
                                                                :key="t.value"
                                                                :value="t.value"
                                                            >
                                                                {{ t.label }}
                                                            </option>
                                                        </Select>
                                                    </div>
                                                    <div class="sm:col-span-8">
                                                        <Input
                                                            v-model="item.name"
                                                            type="text"
                                                            placeholder="Item name *"
                                                            :disabled="isCommitted"
                                                        />
                                                    </div>
                                                    <div class="sm:col-span-4">
                                                        <Input
                                                            v-model="item.brand"
                                                            type="text"
                                                            placeholder="Brand"
                                                            :disabled="isCommitted"
                                                        />
                                                    </div>
                                                    <div class="sm:col-span-4">
                                                        <Input
                                                            v-model="item.part_number"
                                                            type="text"
                                                            placeholder="Part #"
                                                            :disabled="isCommitted"
                                                        />
                                                    </div>
                                                    <div class="sm:col-span-4">
                                                        <Input
                                                            v-model="item.specification"
                                                            type="text"
                                                            placeholder="Spec (e.g. 5W-30)"
                                                            :disabled="isCommitted"
                                                        />
                                                    </div>
                                                    <div class="grid grid-cols-2 gap-2 sm:col-span-6">
                                                        <Input
                                                            v-model="item.quantity"
                                                            type="number"
                                                            inputmode="decimal"
                                                            step="0.01"
                                                            min="0"
                                                            placeholder="Qty"
                                                            :disabled="isCommitted"
                                                            @change="recalcItemTotal(item)"
                                                        />
                                                        <Input
                                                            v-model="item.unit"
                                                            type="text"
                                                            placeholder="Unit (L / each)"
                                                            :disabled="isCommitted"
                                                        />
                                                    </div>
                                                    <div class="grid grid-cols-2 gap-2 sm:col-span-6">
                                                        <Input
                                                            v-model="item.unit_cost"
                                                            type="number"
                                                            inputmode="decimal"
                                                            step="0.01"
                                                            min="0"
                                                            placeholder="Unit $"
                                                            :disabled="isCommitted"
                                                            @change="recalcItemTotal(item)"
                                                        />
                                                        <Input
                                                            v-model="item.total_cost"
                                                            type="number"
                                                            inputmode="decimal"
                                                            step="0.01"
                                                            min="0"
                                                            placeholder="Total $"
                                                            :disabled="isCommitted"
                                                        />
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </Card>
                        </div>

                        <!-- Commit Submit Bar -->
                        <Card v-if="!isCommitted" class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="text-xs text-muted-foreground">
                                <span v-if="!form.vehicle_id" class="font-medium text-amber-600 dark:text-amber-400">
                                    Select a vehicle above to commit.
                                </span>
                                <span v-else-if="selectedCount === 0" class="font-medium text-destructive">
                                    Select at least one entry to commit.
                                </span>
                                <span v-else>
                                    Ready to create <strong>{{ selectedCount }}</strong> service
                                    {{ selectedCount === 1 ? 'entry' : 'entries' }}
                                    {{ form.attach_source_files ? 'with source photos attached.' : '.' }}
                                </span>
                            </div>

                            <Button
                                type="submit"
                                size="lg"
                                class="w-full bg-emerald-600 text-white hover:bg-emerald-700 sm:w-auto"
                                :disabled="
                                    form.processing || isPollingStatus || selectedCount === 0 || form.vehicle_id === ''
                                "
                            >
                                <Loader2 v-if="form.processing" class="size-4 animate-spin" />
                                <Save v-else class="size-4" />
                                <span v-if="form.processing">Committing...</span>
                                <span v-else>
                                    Commit {{ selectedCount }} Reviewed {{ selectedCount === 1 ? 'Entry' : 'Entries' }}
                                </span>
                            </Button>
                        </Card>
                    </form>
                </div>
            </div>
        </div>

        <!-- Discard Confirmation Dialog -->
        <Dialog
            v-model:open="discardDialogOpen"
            title="Discard Scan Draft"
            description="This will permanently delete this scan draft and its uploaded source files. Already committed service entries remain untouched."
        >
            <div class="flex justify-end gap-2 pt-2">
                <Button type="button" variant="outline" @click="discardDialogOpen = false">Cancel</Button>
                <Button
                    type="button"
                    variant="destructive"
                    :disabled="discarding"
                    @click="confirmDiscard"
                >
                    <Trash2 class="size-4" />
                    {{ discarding ? 'Discarding...' : 'Discard Scan' }}
                </Button>
            </div>
        </Dialog>
    </AppLayout>
</template>
