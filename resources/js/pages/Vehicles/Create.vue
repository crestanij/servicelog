<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import Select from '@/components/ui/Select.vue';
import Textarea from '@/components/ui/Textarea.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatKm, formatNzDate } from '@/lib/utils';
import { FUEL_TYPES, type SharedPageProps } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    Bookmark,
    Camera,
    Car,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronUp,
    ClipboardPaste,
    ExternalLink,
    Gauge,
    ImageUp,
    Loader2,
    Search,
    ShieldCheck,
    Sparkles,
    Wrench,
    X,
} from '@lucide/vue';
import { index as adminIntegrationsIndex } from '@routes/admin/integrations';
import {
    lookup as plateLookup,
    parseImage as plateParseImage,
    parseText as plateParseText,
} from '@routes/plate-lookup';
import { create as vehiclesCreate, index as vehiclesIndex, store as vehiclesStore } from '@routes/vehicles';
import axios from 'axios';
import { computed, onMounted, ref } from 'vue';

interface DiscoveredVehicle {
    plate?: string | null;
    make?: string | null;
    model?: string | null;
    submodel?: string | null;
    year?: number | null;
    colour?: string | null;
    vin?: string | null;
    chassis?: string | null;
    fuel_type?: string | null;
    engine_cc?: number | null;
    transmission?: string | null;
    body_style?: string | null;
    first_registered_nz_at?: string | null;
    wof_expires_at?: string | null;
    rego_expires_at?: string | null;
    ruc_enabled?: boolean | null;
}

interface DiscoveredOdometerRow {
    date: string;
    km: number;
    source: string;
    notes: string;
    anomaly: boolean;
    selected: boolean;
}

interface PlateLookupResponse {
    found: boolean;
    plate: string;
    source: string;
    requires_guided_import: boolean;
    message: string;
    links?: {
        carjam: string;
        rightcar: string;
        nzta_check: string;
    };
    vehicle: DiscoveredVehicle | null;
    odometer_history: DiscoveredOdometerRow[];
}

type ReviewFieldKey =
    | 'plate'
    | 'make'
    | 'model'
    | 'submodel'
    | 'year'
    | 'colour'
    | 'fuel_type'
    | 'engine_cc'
    | 'transmission'
    | 'body_style'
    | 'vin'
    | 'chassis'
    | 'first_registered_nz_at'
    | 'wof_expires_at'
    | 'rego_expires_at'
    | 'ruc_enabled';

interface ReviewFieldItem {
    key: ReviewFieldKey;
    label: string;
    rawValue: string | number | boolean;
    displayValue: string;
    selected: boolean;
}

const props = defineProps<{
    prefillPlate: string;
    bookmarkletText: string;
    aiConfigured: boolean;
    carjamMcpConfigured: boolean;
    carjamApiConfigured: boolean;
    appUrl: string;
}>();

const page = usePage<SharedPageProps>();
const isAdmin = computed(() => Boolean(page.props.auth.user?.is_admin));

const axiosConfig = {
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
    },
};

const plateQuery = ref(props.prefillPlate ? props.prefillPlate.toUpperCase() : '');
const lookupLoading = ref(false);
const textParseLoading = ref(false);
const imageParseLoading = ref(false);

const lookupMessage = ref<string | null>(null);
const lookupTone = ref<'info' | 'success' | 'warning' | 'error'>('info');
const guidedOpen = ref(true);
const bookmarkletOpen = ref(false);

const pastedText = ref('');
const selectedImageFile = ref<File | null>(null);
const imageInputKey = ref(0);

const discoveredSource = ref<string>('');
const reviewFields = ref<ReviewFieldItem[]>([]);
const reviewAppliedBanner = ref(false);
const odometerCandidates = ref<DiscoveredOdometerRow[]>([]);
const photoPreview = ref<string | null>(null);

const normalizedPlate = computed(() =>
    plateQuery.value.trim().toUpperCase().replace(/[^A-Z0-9]/g, ''),
);

const externalLinks = computed(() => {
    const encoded = encodeURIComponent(normalizedPlate.value || form.plate.trim().toUpperCase());
    return {
        carjam: `https://www.carjam.co.nz/car/?plate=${encoded}`,
        rightcar: `https://rightcar.govt.nz/detail?plate=${encoded}`,
        nzta_check: 'https://transact.nzta.govt.nz/transactions/CheckExpiry/entry',
    };
});

const bookmarkletHref = computed(() => {
    const base = props.appUrl || (typeof window !== 'undefined' ? window.location.origin : '');
    const target = `${base}${vehiclesCreate.url()}`;
    return `javascript:(function(){var t=(document.body.innerText||'').slice(0,12000);window.open(${JSON.stringify(target)}+'?import_text='+encodeURIComponent(t),'_blank');})();`;
});

const acceptedOdometerCount = computed(() => odometerCandidates.value.filter((r) => r.selected).length);
const anomalyCount = computed(() => odometerCandidates.value.filter((r) => r.anomaly).length);

const form = useForm({
    plate: props.prefillPlate ? props.prefillPlate.toUpperCase() : '',
    nickname: '',
    make: '',
    model: '',
    submodel: '',
    year: '',
    colour: '',
    vin: '',
    chassis: '',
    fuel_type: 'petrol',
    engine_cc: '',
    transmission: '',
    body_style: '',
    first_registered_nz_at: '',
    purchased_at: '',
    wof_expires_at: '',
    rego_expires_at: '',
    ruc_enabled: false,
    ruc_paid_to_km: '',
    ruc_licence_number: '',
    specs_json: {
        oil_grade: '',
        oil_capacity: '',
        tyre_size: '',
        tyre_pressure: '',
        wiper_size: '',
        battery: '',
    },
    external_source: '',
    notes: '',
    initial_odometer_km: '',
    initial_odometer_date: new Date().toISOString().slice(0, 10),
    seed_default_schedules: true,
    photo: null as File | null,
});

const FIELD_META: Array<{ key: ReviewFieldKey; label: string; isDate?: boolean }> = [
    { key: 'plate', label: 'NZ Plate' },
    { key: 'make', label: 'Make' },
    { key: 'model', label: 'Model' },
    { key: 'submodel', label: 'Submodel' },
    { key: 'year', label: 'Year' },
    { key: 'colour', label: 'Colour' },
    { key: 'fuel_type', label: 'Fuel Type' },
    { key: 'engine_cc', label: 'Engine CC' },
    { key: 'transmission', label: 'Transmission' },
    { key: 'body_style', label: 'Body Style' },
    { key: 'vin', label: 'VIN' },
    { key: 'chassis', label: 'Chassis' },
    { key: 'first_registered_nz_at', label: 'First NZ Rego', isDate: true },
    { key: 'wof_expires_at', label: 'WOF Expiry', isDate: true },
    { key: 'rego_expires_at', label: 'Rego Expiry', isDate: true },
    { key: 'ruc_enabled', label: 'RUC Applicable' },
];

function populateReviewFromPayload(data: PlateLookupResponse) {
    lookupMessage.value = data.message || null;
    discoveredSource.value = data.source || '';
    reviewAppliedBanner.value = false;

    if (data.plate) {
        plateQuery.value = data.plate;
        if (!form.plate) {
            form.plate = data.plate;
        }
    }

    // Keep optional paste/photo import drawer tucked away so fallback goes cleanly to manual entry
    if (data.found) {
        guidedOpen.value = false;
    }

    const items: ReviewFieldItem[] = [];
    if (data.vehicle) {
        for (const meta of FIELD_META) {
            const val = data.vehicle[meta.key];
            if (val === null || val === undefined || val === '') {
                continue;
            }
            if (meta.key === 'ruc_enabled' && val === false) {
                continue;
            }
            let display = String(val);
            if (meta.isDate && typeof val === 'string') {
                display = formatNzDate(val);
            } else if (meta.key === 'engine_cc' && typeof val === 'number') {
                display = `${val.toLocaleString('en-NZ')} cc`;
            } else if (meta.key === 'fuel_type' && typeof val === 'string') {
                display = FUEL_TYPES.find((f) => f.value === val)?.label ?? val;
            } else if (meta.key === 'ruc_enabled') {
                display = val ? 'Yes (Diesel / EV / PHEV)' : 'No';
            }

            items.push({
                key: meta.key,
                label: meta.label,
                rawValue: val,
                displayValue: display,
                selected: true,
            });
        }
    }

    // Only open review banner if meaningful fields were found (not just the plate echoed back)
    const hasMeaningfulFields = items.some((i) => i.key !== 'plate');
    reviewFields.value = hasMeaningfulFields ? items : [];

    if (Array.isArray(data.odometer_history) && data.odometer_history.length > 0) {
        odometerCandidates.value = data.odometer_history.map((r) => ({
            ...r,
            selected: r.selected ?? !r.anomaly,
        }));
    }

    if (data.found) {
        lookupTone.value = 'success';
    } else if (data.requires_guided_import) {
        lookupTone.value = 'warning';
    } else {
        lookupTone.value = 'info';
    }
}

async function handlePlateLookup() {
    const plate = normalizedPlate.value;
    if (!plate) {
        lookupTone.value = 'error';
        lookupMessage.value = 'Enter an NZ number plate first (e.g. ABC123).';
        return;
    }

    form.plate = plate;
    lookupLoading.value = true;
    lookupMessage.value = null;

    try {
        const res = await axios.post<PlateLookupResponse>(
            plateLookup.url(),
            { plate },
            axiosConfig,
        );
        populateReviewFromPayload(res.data);
    } catch {
        lookupTone.value = 'warning';
        lookupMessage.value =
            'Could not reach lookup service. Enter the vehicle details manually below, or expand More Import Options.';
    } finally {
        lookupLoading.value = false;
    }
}

async function handleParseText() {
    if (!pastedText.value.trim()) {
        lookupTone.value = 'error';
        lookupMessage.value = 'Paste the text from a CarJam or RightCar page first.';
        return;
    }

    textParseLoading.value = true;
    try {
        const res = await axios.post<PlateLookupResponse>(
            plateParseText.url(),
            {
                text: pastedText.value,
                plate: normalizedPlate.value || form.plate || null,
            },
            axiosConfig,
        );
        populateReviewFromPayload(res.data);
    } catch {
        lookupTone.value = 'error';
        lookupMessage.value = 'Failed to parse pasted text. Please try again or enter details manually.';
    } finally {
        textParseLoading.value = false;
    }
}

function handleImportImageSelect(event: Event) {
    const input = event.target as HTMLInputElement;
    selectedImageFile.value = input.files?.[0] ?? null;
}

async function handleParseImage() {
    if (!selectedImageFile.value) {
        lookupTone.value = 'error';
        lookupMessage.value = 'Choose a screenshot or rego/WOF label photo first.';
        return;
    }

    imageParseLoading.value = true;
    try {
        const fd = new FormData();
        fd.append('image', selectedImageFile.value);
        if (normalizedPlate.value || form.plate) {
            fd.append('plate', normalizedPlate.value || form.plate);
        }

        const res = await axios.post<PlateLookupResponse>(
            plateParseImage.url(),
            fd,
            axiosConfig,
        );
        populateReviewFromPayload(res.data);
        selectedImageFile.value = null;
        imageInputKey.value++;
    } catch {
        lookupTone.value = 'error';
        lookupMessage.value = 'Image extraction failed. Ensure the image is under 15 MB or paste CarJam text instead.';
    } finally {
        imageParseLoading.value = false;
    }
}

function applyDiscoveredFields(onlySelected: boolean) {
    for (const item of reviewFields.value) {
        if (onlySelected && !item.selected) continue;

        if (item.key === 'ruc_enabled') {
            form.ruc_enabled = Boolean(item.rawValue);
        } else {
            form[item.key] = String(item.rawValue);
            if (item.key === 'fuel_type' && ['diesel', 'ev', 'phev'].includes(String(item.rawValue))) {
                form.ruc_enabled = true;
            }
        }
    }

    if (discoveredSource.value) {
        form.external_source = discoveredSource.value;
    }
    reviewAppliedBanner.value = true;
    reviewFields.value = [];
}

function clearReviewFields() {
    reviewFields.value = [];
}

function selectAllOdometer(value: boolean) {
    for (const row of odometerCandidates.value) {
        row.selected = value;
    }
}

function selectValidOdometerOnly() {
    for (const row of odometerCandidates.value) {
        row.selected = !row.anomaly;
    }
}

function handleVehiclePhotoChange(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    form.photo = file;
    photoPreview.value = file ? URL.createObjectURL(file) : null;
}

function handleFuelChange(val: string) {
    form.fuel_type = val;
    if (['diesel', 'ev', 'phev'].includes(val)) {
        form.ruc_enabled = true;
    }
}

function submit() {
    const acceptedHistory = odometerCandidates.value
        .filter((r) => r.selected)
        .map((r) => ({
            date: r.date,
            km: r.km,
            source: r.source || 'carjam_import',
            notes: r.notes || 'Imported during vehicle setup',
        }));

    form.transform((data) => {
        const payload: Record<string, unknown> = {
            ...data,
            odometer_history: acceptedHistory.length > 0 ? acceptedHistory : undefined,
        };
        if (!data.photo) {
            delete payload.photo;
        }
        return payload;
    }).post(vehiclesStore.url());
}

onMounted(() => {
    if (props.bookmarkletText && props.bookmarkletText.trim().length > 0) {
        pastedText.value = props.bookmarkletText;
        guidedOpen.value = true;
        handleParseText();
    }
});
</script>

<template>
    <Head title="Add Vehicle" />
    <AppLayout title="Add Vehicle">
        <div class="space-y-5">
            <!-- Page Header -->
            <div class="min-w-0">
                <Link
                    :href="vehiclesIndex.url()"
                    class="mb-1 inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft class="size-3.5" />
                    Back to Garage
                </Link>
                <h1 class="text-2xl font-bold tracking-tight">Add Vehicle to Garage</h1>
                <p class="text-sm text-muted-foreground">
                    Look up an NZ number plate for free, import CarJam odometer history, or enter details manually.
                </p>
            </div>

            <!-- STAR FEATURE: Hybrid Free NZ Plate Lookup Card -->
            <Card class="overflow-hidden border-emerald-500/30">
                <div class="border-b border-border bg-emerald-500/5 px-5 py-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Sparkles class="size-4 text-emerald-600 dark:text-emerald-400" />
                            <h2 class="text-base font-semibold">NZ Number Plate Lookup</h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <Badge v-if="carjamMcpConfigured" variant="success">CarJam MCP Active</Badge>
                            <Badge v-else-if="carjamApiConfigured" variant="success">CarJam API Active</Badge>
                            <Badge v-else variant="secondary">Auto Lookup + Manual</Badge>
                            <Link
                                v-if="isAdmin && !carjamMcpConfigured"
                                :href="adminIntegrationsIndex.url()"
                                class="text-xs font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                            >
                                Configure CarJam MCP →
                            </Link>
                        </div>
                    </div>

                    <!-- Plate Lookup Bar -->
                    <div class="mt-3 flex flex-col gap-2.5 sm:flex-row">
                        <div class="relative flex-1 sm:max-w-xs">
                            <Input
                                v-model="plateQuery"
                                type="text"
                                maxlength="10"
                                placeholder="Enter NZ plate (e.g. ABC123)"
                                class="h-11 font-mono text-base font-bold uppercase tracking-widest md:h-10"
                                @keyup.enter="handlePlateLookup"
                            />
                        </div>
                        <Button
                            type="button"
                            :disabled="lookupLoading"
                            class="bg-emerald-600 text-white hover:bg-emerald-700"
                            @click="handlePlateLookup"
                        >
                            <Loader2 v-if="lookupLoading" class="size-4 animate-spin" />
                            <Search v-else class="size-4" />
                            {{ lookupLoading ? 'Looking Up...' : 'Look Up Plate' }}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            @click="guidedOpen = !guidedOpen"
                        >
                            <ClipboardPaste class="size-4" />
                            More Import Options
                            <ChevronUp v-if="guidedOpen" class="size-4" />
                            <ChevronDown v-else class="size-4" />
                        </Button>
                    </div>

                    <!-- Status Banner -->
                    <div
                        v-if="lookupMessage"
                        :class="[
                            'mt-3 rounded-lg border px-3.5 py-2.5 text-xs',
                            lookupTone === 'success'
                                ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-800 dark:text-emerald-300'
                                : lookupTone === 'warning'
                                  ? 'border-amber-500/30 bg-amber-500/10 text-amber-800 dark:text-amber-300'
                                  : lookupTone === 'error'
                                    ? 'border-destructive/30 bg-destructive/10 text-destructive'
                                    : 'border-border bg-muted text-foreground',
                        ]"
                    >
                        {{ lookupMessage }}
                    </div>
                </div>

                <!-- Inline Guided Free Import Card -->
                <div v-if="guidedOpen" class="space-y-4 p-5">
                    <!-- 1-Click External NZ Portals -->
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-muted/40 p-3.5">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold">Step A — Open official NZ lookup in a new tab</p>
                            <p class="text-xs text-muted-foreground">
                                Press <kbd class="rounded border border-border bg-background px-1 py-0.5 font-mono text-[10px]">Ctrl+A</kbd> then
                                <kbd class="rounded border border-border bg-background px-1 py-0.5 font-mono text-[10px]">Ctrl+C</kbd> on CarJam or RightCar, then paste below — 100% free &amp; zero AI tokens needed!
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a
                                :href="externalLinks.carjam"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-input bg-background px-3 py-1.5 text-xs font-medium shadow-xs hover:bg-accent"
                            >
                                Open on CarJam
                                <ExternalLink class="size-3.5" />
                            </a>
                            <a
                                :href="externalLinks.rightcar"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-input bg-background px-3 py-1.5 text-xs font-medium shadow-xs hover:bg-accent"
                            >
                                Open on RightCar
                                <ExternalLink class="size-3.5" />
                            </a>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <!-- Paste CarJam / RightCar Text -->
                        <div class="flex flex-col justify-between space-y-2.5 rounded-lg border border-border p-4">
                            <div class="space-y-2">
                                <Label for="paste_carjam" class="flex items-center gap-1.5 text-xs font-semibold">
                                    <ClipboardPaste class="size-3.5 text-emerald-600" />
                                    Paste CarJam / RightCar Report Text
                                </Label>
                                <Textarea
                                    id="paste_carjam"
                                    v-model="pastedText"
                                    rows="5"
                                    placeholder="Paste copied page text from CarJam or RightCar here (includes make, model, VIN, WOF/Rego expiry, and full odometer history table)..."
                                />
                            </div>
                            <Button
                                type="button"
                                variant="secondary"
                                :disabled="textParseLoading || !pastedText.trim()"
                                class="w-full"
                                @click="handleParseText"
                            >
                                <Loader2 v-if="textParseLoading" class="size-4 animate-spin" />
                                <Sparkles v-else class="size-4" />
                                {{ textParseLoading ? 'Parsing Text...' : 'Parse Pasted Text' }}
                            </Button>
                        </div>

                        <!-- Upload Screenshot or Rego/WOF Label Photo -->
                        <div class="flex flex-col justify-between space-y-3 rounded-lg border border-border p-4">
                            <div class="space-y-2">
                                <Label for="import_image" class="flex items-center gap-1.5 text-xs font-semibold">
                                    <ImageUp class="size-3.5 text-emerald-600" />
                                    Upload Screenshot or Windscreen Rego/WOF Label Photo
                                </Label>
                                <p class="text-xs text-muted-foreground">
                                    Snap your NZ windscreen rego/WOF sticker or upload a CarJam screenshot.
                                    <span v-if="!aiConfigured" class="text-amber-600 dark:text-amber-400">
                                        (Requires GEMINI_API_KEY in .env; text paste works without an API key.)
                                    </span>
                                </p>
                                <label
                                    for="import_image"
                                    class="flex min-h-24 cursor-pointer flex-col items-center justify-center gap-1.5 rounded-lg border border-dashed border-border bg-muted/30 p-3 text-center transition-colors hover:bg-muted/60"
                                >
                                    <Camera class="size-5 text-muted-foreground" />
                                    <span class="text-xs font-medium">
                                        {{ selectedImageFile ? selectedImageFile.name : 'Tap to take photo or choose image' }}
                                    </span>
                                    <span class="text-[11px] text-muted-foreground">JPG, PNG, WebP (max 15 MB)</span>
                                </label>
                                <input
                                    :key="imageInputKey"
                                    id="import_image"
                                    type="file"
                                    accept="image/*"
                                    class="sr-only"
                                    @change="handleImportImageSelect"
                                />
                            </div>
                            <Button
                                type="button"
                                variant="secondary"
                                :disabled="imageParseLoading || !selectedImageFile"
                                class="w-full"
                                @click="handleParseImage"
                            >
                                <Loader2 v-if="imageParseLoading" class="size-4 animate-spin" />
                                <ImageUp v-else class="size-4" />
                                {{ imageParseLoading ? 'Extracting from Image...' : 'Extract from Image' }}
                            </Button>
                        </div>
                    </div>

                    <!-- Collapsible Desktop Bookmarklet Helper -->
                    <div class="rounded-lg border border-border bg-muted/20">
                        <button
                            type="button"
                            class="flex min-h-11 w-full items-center justify-between px-4 py-2 text-left text-xs font-medium text-muted-foreground hover:text-foreground cursor-pointer"
                            @click="bookmarkletOpen = !bookmarkletOpen"
                        >
                            <span class="inline-flex items-center gap-1.5">
                                <Bookmark class="size-3.5" />
                                Desktop Bookmarklet Helper (1-Click Import from CarJam / RightCar)
                            </span>
                            <ChevronUp v-if="bookmarkletOpen" class="size-4" />
                            <ChevronDown v-else class="size-4" />
                        </button>
                        <div v-if="bookmarkletOpen" class="space-y-2 border-t border-border px-4 py-3 text-xs text-muted-foreground">
                            <p>
                                Drag this button to your browser bookmarks bar. Next time you open a vehicle on CarJam or RightCar, click it to send the page straight into ServiceLog:
                            </p>
                            <div class="flex flex-wrap items-center gap-3 pt-1">
                                <a
                                    :href="bookmarkletHref"
                                    class="inline-flex items-center gap-1.5 rounded-md border border-emerald-500/40 bg-emerald-500/15 px-3 py-1.5 font-semibold text-emerald-700 hover:bg-emerald-500/25 dark:text-emerald-300"
                                    title="Drag me to your bookmarks bar"
                                    @click.prevent
                                >
                                    <Bookmark class="size-3.5" />
                                    Send to ServiceLog
                                </a>
                                <span class="text-[11px]">← Drag to bookmarks bar (don't click directly here)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </Card>

            <!-- STEP 1 REVIEW BANNER: Discovered Vehicle Fields -->
            <Card
                v-if="reviewFields.length > 0"
                class="border-emerald-500/40 bg-emerald-500/5 p-5"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-base font-semibold text-emerald-800 dark:text-emerald-300">
                            <CheckCircle2 class="size-4" />
                            Step 1: Review Discovered Vehicle Details
                        </h2>
                        <p class="text-xs text-muted-foreground">
                            Uncheck any field you want to decline, then apply accepted details into the vehicle form below.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            size="sm"
                            class="bg-emerald-600 text-white hover:bg-emerald-700"
                            @click="applyDiscoveredFields(false)"
                        >
                            <Check class="size-3.5" />
                            Accept All ({{ reviewFields.length }})
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="applyDiscoveredFields(true)"
                        >
                            Apply Selected
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="ghost"
                            @click="clearReviewFields"
                        >
                            <X class="size-3.5" />
                            Clear
                        </Button>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    <label
                        v-for="item in reviewFields"
                        :key="item.key"
                        class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-lg border border-border bg-card px-3 py-2 text-xs transition-colors hover:border-emerald-500/40"
                    >
                        <input
                            v-model="item.selected"
                            type="checkbox"
                            class="size-4 shrink-0 rounded border-input accent-emerald-600"
                        />
                        <div class="min-w-0">
                            <p class="text-[11px] text-muted-foreground">{{ item.label }}</p>
                            <p class="truncate font-semibold text-foreground">{{ item.displayValue }}</p>
                        </div>
                    </label>
                </div>
            </Card>

            <div
                v-else-if="reviewAppliedBanner"
                class="flex items-center justify-between gap-2 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-2.5 text-xs text-emerald-800 dark:text-emerald-300"
            >
                <span class="inline-flex items-center gap-2 font-medium">
                    <CheckCircle2 class="size-4" />
                    Discovered vehicle details applied to the form below. Review or tweak any fields before saving.
                </span>
                <button type="button" class="cursor-pointer opacity-70 hover:opacity-100" @click="reviewAppliedBanner = false">
                    <X class="size-4" />
                </button>
            </div>

            <!-- STEP 2: Odometer History Import Table -->
            <Card v-if="odometerCandidates.length > 0" class="overflow-hidden border-amber-500/30">
                <div class="flex flex-col gap-3 border-b border-border bg-muted/40 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="flex items-center gap-2 text-base font-semibold">
                            <Gauge class="size-4 text-emerald-600 dark:text-emerald-400" />
                            Step 2: Review Odometer History Import ({{ acceptedOdometerCount }} / {{ odometerCandidates.length }} selected)
                        </h2>
                        <p class="text-xs text-muted-foreground">
                            Accepted readings will be imported into your vehicle's mileage chart when you save.
                            <span v-if="anomalyCount > 0" class="font-medium text-amber-700 dark:text-amber-400">
                                {{ anomalyCount }} potential anomaly row{{ anomalyCount === 1 ? '' : 's' }} flagged in amber.
                            </span>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <Button type="button" size="sm" variant="outline" @click="selectAllOdometer(true)">
                            Select All
                        </Button>
                        <Button
                            v-if="anomalyCount > 0"
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="selectValidOdometerOnly"
                        >
                            Valid Only
                        </Button>
                        <Button type="button" size="sm" variant="ghost" @click="selectAllOdometer(false)">
                            Decline All
                        </Button>
                    </div>
                </div>

                <div class="max-h-72 overflow-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="sticky top-0 bg-card text-[11px] uppercase tracking-wider text-muted-foreground shadow-2xs">
                            <tr class="border-b border-border">
                                <th class="w-10 px-4 py-2.5">Import</th>
                                <th class="px-3 py-2.5">Date</th>
                                <th class="px-3 py-2.5 text-right">Odometer</th>
                                <th class="px-3 py-2.5">Notes / Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="(row, idx) in odometerCandidates"
                                :key="`${row.date}-${row.km}-${idx}`"
                                :class="row.anomaly ? 'bg-amber-500/10' : ''"
                            >
                                <td class="px-4 py-2">
                                    <input
                                        v-model="row.selected"
                                        type="checkbox"
                                        class="size-4 cursor-pointer rounded border-input accent-emerald-600"
                                    />
                                </td>
                                <td class="whitespace-nowrap px-3 py-2 font-medium tabular-nums">
                                    {{ formatNzDate(row.date) }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums">
                                    {{ formatKm(row.km) }}
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-muted-foreground">{{ row.notes }}</span>
                                        <Badge v-if="row.anomaly" variant="warning" class="gap-1">
                                            <AlertTriangle class="size-3" />
                                            Lower than prior reading
                                        </Badge>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>

            <!-- FULL VEHICLE DETAILS FORM -->
            <form class="space-y-5" @submit.prevent="submit">
                <!-- Core Vehicle Details -->
                <Card class="p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <Car class="size-4 text-emerald-600 dark:text-emerald-400" />
                        <h2 class="text-base font-semibold">Vehicle Details</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="space-y-1.5">
                            <Label for="plate">NZ Number Plate *</Label>
                            <Input id="plate" v-model="form.plate" required class="font-mono uppercase" placeholder="ABC123" />
                            <p v-if="form.errors.plate" class="text-xs text-destructive">{{ form.errors.plate }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="nickname">Nickname (optional)</Label>
                            <Input id="nickname" v-model="form.nickname" placeholder="e.g. Daily Commuter" />
                            <p v-if="form.errors.nickname" class="text-xs text-destructive">{{ form.errors.nickname }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="year">Year</Label>
                            <Input id="year" v-model="form.year" type="number" min="1900" max="2100" placeholder="2019" />
                            <p v-if="form.errors.year" class="text-xs text-destructive">{{ form.errors.year }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="make">Make *</Label>
                            <Input id="make" v-model="form.make" required placeholder="Toyota" />
                            <p v-if="form.errors.make" class="text-xs text-destructive">{{ form.errors.make }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="model">Model *</Label>
                            <Input id="model" v-model="form.model" required placeholder="Corolla" />
                            <p v-if="form.errors.model" class="text-xs text-destructive">{{ form.errors.model }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="submodel">Submodel / Trim</Label>
                            <Input id="submodel" v-model="form.submodel" placeholder="GX Hybrid" />
                            <p v-if="form.errors.submodel" class="text-xs text-destructive">{{ form.errors.submodel }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="fuel_type">Fuel Type *</Label>
                            <Select id="fuel_type" :model-value="form.fuel_type" @update:model-value="handleFuelChange">
                                <option v-for="fuel in FUEL_TYPES" :key="fuel.value" :value="fuel.value">
                                    {{ fuel.label }}
                                </option>
                            </Select>
                            <p v-if="form.errors.fuel_type" class="text-xs text-destructive">{{ form.errors.fuel_type }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="engine_cc">Engine CC</Label>
                            <Input id="engine_cc" v-model="form.engine_cc" type="number" min="50" max="20000" placeholder="1798" />
                            <p v-if="form.errors.engine_cc" class="text-xs text-destructive">{{ form.errors.engine_cc }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="transmission">Transmission</Label>
                            <Input id="transmission" v-model="form.transmission" placeholder="CVT / 6-Speed Auto" />
                            <p v-if="form.errors.transmission" class="text-xs text-destructive">{{ form.errors.transmission }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="colour">Colour</Label>
                            <Input id="colour" v-model="form.colour" placeholder="White" />
                            <p v-if="form.errors.colour" class="text-xs text-destructive">{{ form.errors.colour }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="body_style">Body Style</Label>
                            <Input id="body_style" v-model="form.body_style" placeholder="Hatchback / SUV / Ute" />
                            <p v-if="form.errors.body_style" class="text-xs text-destructive">{{ form.errors.body_style }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="vin">VIN</Label>
                            <Input id="vin" v-model="form.vin" class="font-mono uppercase" placeholder="17-character VIN" />
                            <p v-if="form.errors.vin" class="text-xs text-destructive">{{ form.errors.vin }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="chassis">Chassis</Label>
                            <Input id="chassis" v-model="form.chassis" class="font-mono uppercase" placeholder="Optional chassis code" />
                            <p v-if="form.errors.chassis" class="text-xs text-destructive">{{ form.errors.chassis }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="first_registered_nz_at">First Registered in NZ</Label>
                            <Input id="first_registered_nz_at" v-model="form.first_registered_nz_at" type="date" />
                            <p v-if="form.errors.first_registered_nz_at" class="text-xs text-destructive">
                                {{ form.errors.first_registered_nz_at }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="purchased_at">Purchased Date</Label>
                            <Input id="purchased_at" v-model="form.purchased_at" type="date" />
                            <p v-if="form.errors.purchased_at" class="text-xs text-destructive">{{ form.errors.purchased_at }}</p>
                        </div>
                    </div>
                </Card>

                <!-- Current Odometer & NZ Compliance -->
                <Card class="p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <ShieldCheck class="size-4 text-emerald-600 dark:text-emerald-400" />
                        <h2 class="text-base font-semibold">Odometer & NZ Compliance (WOF, Rego, RUC)</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="space-y-1.5">
                            <Label for="initial_odometer_km">Current Odometer (km)</Label>
                            <Input
                                id="initial_odometer_km"
                                v-model="form.initial_odometer_km"
                                type="number"
                                min="0"
                                max="5000000"
                                placeholder="e.g. 124500"
                            />
                            <p v-if="form.errors.initial_odometer_km" class="text-xs text-destructive">
                                {{ form.errors.initial_odometer_km }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="initial_odometer_date">Odometer Reading Date</Label>
                            <Input id="initial_odometer_date" v-model="form.initial_odometer_date" type="date" />
                            <p v-if="form.errors.initial_odometer_date" class="text-xs text-destructive">
                                {{ form.errors.initial_odometer_date }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="wof_expires_at">WOF / COF Expiry</Label>
                            <Input id="wof_expires_at" v-model="form.wof_expires_at" type="date" />
                            <p v-if="form.errors.wof_expires_at" class="text-xs text-destructive">{{ form.errors.wof_expires_at }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="rego_expires_at">NZ Rego Expiry</Label>
                            <Input id="rego_expires_at" v-model="form.rego_expires_at" type="date" />
                            <p v-if="form.errors.rego_expires_at" class="text-xs text-destructive">{{ form.errors.rego_expires_at }}</p>
                        </div>

                        <div class="flex items-end pb-1">
                            <label class="inline-flex min-h-10 cursor-pointer items-center gap-2.5 text-sm font-medium">
                                <input
                                    v-model="form.ruc_enabled"
                                    type="checkbox"
                                    class="size-4 rounded border-input accent-emerald-600"
                                />
                                Track Road User Charges (RUC)
                            </label>
                        </div>

                        <template v-if="form.ruc_enabled">
                            <div class="space-y-1.5">
                                <Label for="ruc_paid_to_km">RUC Paid To (km)</Label>
                                <Input id="ruc_paid_to_km" v-model="form.ruc_paid_to_km" type="number" min="0" placeholder="140000" />
                                <p v-if="form.errors.ruc_paid_to_km" class="text-xs text-destructive">
                                    {{ form.errors.ruc_paid_to_km }}
                                </p>
                            </div>

                            <div class="space-y-1.5">
                                <Label for="ruc_licence_number">RUC Licence Number</Label>
                                <Input
                                    id="ruc_licence_number"
                                    v-model="form.ruc_licence_number"
                                    class="font-mono uppercase"
                                    placeholder="Optional label number"
                                />
                                <p v-if="form.errors.ruc_licence_number" class="text-xs text-destructive">
                                    {{ form.errors.ruc_licence_number }}
                                </p>
                            </div>
                        </template>
                    </div>
                </Card>

                <!-- Glovebox Quick-Specs -->
                <Card class="p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <Wrench class="size-4 text-emerald-600 dark:text-emerald-400" />
                        <h2 class="text-base font-semibold">Glovebox Quick-Specs (Optional)</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="space-y-1.5">
                            <Label for="oil_grade">Engine Oil Grade</Label>
                            <Input id="oil_grade" v-model="form.specs_json.oil_grade" placeholder="e.g. 0W-20 Full Synthetic" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="oil_capacity">Sump Oil Capacity</Label>
                            <Input id="oil_capacity" v-model="form.specs_json.oil_capacity" placeholder="e.g. 4.2 L" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="tyre_size">Tyre Size</Label>
                            <Input id="tyre_size" v-model="form.specs_json.tyre_size" placeholder="e.g. 205/55R16" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="tyre_pressure">Tyre Pressure</Label>
                            <Input id="tyre_pressure" v-model="form.specs_json.tyre_pressure" placeholder="e.g. 34 PSI" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="wiper_size">Wiper Blade Sizes</Label>
                            <Input id="wiper_size" v-model="form.specs_json.wiper_size" placeholder="e.g. 24&quot; / 16&quot;" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="battery">Battery Spec</Label>
                            <Input id="battery" v-model="form.specs_json.battery" placeholder="e.g. NS60L MF" />
                        </div>
                    </div>
                </Card>

                <!-- Photo, Notes & Schedule Seeding -->
                <Card class="p-5">
                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="vehicle_photo">Vehicle Photo (Optional)</Label>
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                                <div class="aspect-[16/10] w-36 shrink-0 overflow-hidden rounded-lg border border-border bg-muted">
                                    <img
                                        v-if="photoPreview"
                                        :src="photoPreview"
                                        alt="Vehicle preview"
                                        class="h-full w-full object-cover"
                                    />
                                    <div v-else class="flex h-full w-full items-center justify-center text-muted-foreground/50">
                                        <Car class="size-8" />
                                    </div>
                                </div>
                                <div class="space-y-1.5">
                                    <label
                                        for="vehicle_photo"
                                        class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-md border border-input bg-background px-3.5 py-2 text-xs font-medium shadow-xs hover:bg-accent"
                                    >
                                        <Camera class="size-4" />
                                        {{ form.photo ? form.photo.name : 'Choose Vehicle Photo' }}
                                    </label>
                                    <input
                                        id="vehicle_photo"
                                        type="file"
                                        accept="image/*"
                                        class="sr-only"
                                        @change="handleVehiclePhotoChange"
                                    />
                                    <p class="text-[11px] text-muted-foreground">JPG, PNG, or WebP up to 12 MB.</p>
                                    <p v-if="form.errors.photo" class="text-xs text-destructive">{{ form.errors.photo }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div class="space-y-1.5">
                                <Label for="notes">Notes</Label>
                                <Textarea
                                    id="notes"
                                    v-model="form.notes"
                                    rows="3"
                                    placeholder="Optional notes, paint code, radio code, or ownership details..."
                                />
                            </div>

                            <label class="flex min-h-10 cursor-pointer items-start gap-2.5 text-sm">
                                <input
                                    v-model="form.seed_default_schedules"
                                    type="checkbox"
                                    class="mt-0.5 size-4 rounded border-input accent-emerald-600"
                                />
                                <span>
                                    <span class="font-medium">Seed default NZ maintenance schedules</span>
                                    <span class="block text-xs text-muted-foreground">
                                        Automatically creates Oil &amp; Filter, Brake Fluid, Air/Cabin Filter, Tyre Rotation, and Coolant schedules.
                                    </span>
                                </span>
                            </label>
                        </div>
                    </div>
                </Card>

                <!-- Form Submit Bar -->
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <Link :href="vehiclesIndex.url()" class="w-full sm:w-auto">
                        <Button type="button" variant="outline" class="w-full">Cancel</Button>
                    </Link>
                    <Button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full bg-emerald-600 text-white hover:bg-emerald-700 sm:w-auto"
                    >
                        <Loader2 v-if="form.processing" class="size-4 animate-spin" />
                        <Car v-else class="size-4" />
                        {{
                            form.processing
                                ? 'Saving Vehicle...'
                                : acceptedOdometerCount > 0
                                  ? `Save Vehicle & Import ${acceptedOdometerCount} Odometer Readings`
                                  : 'Save Vehicle to Garage'
                        }}
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
