<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import Select from '@/components/ui/Select.vue';
import Textarea from '@/components/ui/Textarea.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatKm, formatNzd } from '@/lib/utils';
import { SERVICE_CATEGORIES, type ServiceItemRecord } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Calculator,
    Camera,
    CheckSquare,
    FileText,
    Paperclip,
    Plus,
    Save,
    Sparkles,
    Trash2,
    Upload,
    Wrench,
} from '@lucide/vue';
import { store as serviceEventsStore } from '@routes/service-events';
import { show as vehiclesShow } from '@routes/vehicles';
import { computed, onUnmounted, ref } from 'vue';

interface VehicleProp {
    id: number;
    plate: string;
    display_name: string;
    latest_km: number | null;
}

interface WorkshopOption {
    id: number;
    name: string;
    type: string;
}

interface ScheduleOption {
    id: number;
    name: string;
    category: string;
}

interface EditableItem extends ServiceItemRecord {
    _key: number;
}

type AttachmentCategory = 'invoice' | 'logbook_page' | 'workshop_note' | 'photo' | 'receipt';

interface QueuedAttachment {
    _key: number;
    file: File;
    previewUrl: string | null;
    isImage: boolean;
    category: AttachmentCategory;
    caption: string;
}

const props = defineProps<{
    vehicle: VehicleProp;
    workshops: WorkshopOption[];
    schedules: ScheduleOption[];
    defaultCategory: string;
}>();

const ITEM_TYPES = [
    { value: 'part', label: 'Part' },
    { value: 'consumable', label: 'Consumable' },
    { value: 'labour', label: 'Labour' },
    { value: 'fee', label: 'Fee' },
] as const;

const ATTACHMENT_CATEGORIES: ReadonlyArray<{ value: AttachmentCategory; label: string }> = [
    { value: 'invoice', label: 'Garage Invoice' },
    { value: 'receipt', label: 'Receipt' },
    { value: 'logbook_page', label: 'Logbook Page' },
    { value: 'workshop_note', label: 'Workshop Note' },
    { value: 'photo', label: 'Photo' },
];

const QUICK_PRESETS: ReadonlyArray<{
    label: string;
    item: Omit<ServiceItemRecord, 'id'>;
}> = [
    {
        label: 'Engine Oil',
        item: {
            item_type: 'consumable',
            category: 'engine_oil',
            name: 'Engine Oil',
            brand: '',
            part_number: '',
            specification: '5W-30 Full Synthetic',
            quantity: 4.5,
            unit: 'L',
            unit_cost: '',
            total_cost: '',
            warranty_months: '',
            warranty_km: '',
        },
    },
    {
        label: 'Oil Filter',
        item: {
            item_type: 'part',
            category: 'oil_filter',
            name: 'Oil Filter',
            brand: '',
            part_number: '',
            specification: '',
            quantity: 1,
            unit: 'each',
            unit_cost: '',
            total_cost: '',
            warranty_months: '',
            warranty_km: '',
        },
    },
    {
        label: 'Air Filter',
        item: {
            item_type: 'part',
            category: 'air_filter',
            name: 'Engine Air Filter',
            brand: '',
            part_number: '',
            specification: '',
            quantity: 1,
            unit: 'each',
            unit_cost: '',
            total_cost: '',
            warranty_months: '',
            warranty_km: '',
        },
    },
    {
        label: 'Cabin Filter',
        item: {
            item_type: 'part',
            category: 'cabin_filter',
            name: 'Cabin Pollen Filter',
            brand: '',
            part_number: '',
            specification: '',
            quantity: 1,
            unit: 'each',
            unit_cost: '',
            total_cost: '',
            warranty_months: '',
            warranty_km: '',
        },
    },
    {
        label: 'Brake Pads',
        item: {
            item_type: 'part',
            category: 'brake_pads',
            name: 'Front Brake Pads',
            brand: '',
            part_number: '',
            specification: '',
            quantity: 1,
            unit: 'set',
            unit_cost: '',
            total_cost: '',
            warranty_months: 12,
            warranty_km: 20000,
        },
    },
    {
        label: 'WOF Inspection',
        item: {
            item_type: 'fee',
            category: 'wof',
            name: 'Warrant of Fitness (WOF) Inspection',
            brand: '',
            part_number: '',
            specification: '',
            quantity: 1,
            unit: 'each',
            unit_cost: '',
            total_cost: '',
            warranty_months: '',
            warranty_km: '',
        },
    },
];

let nextKey = 1;
const todayIso = new Date().toISOString().slice(0, 10);

const form = useForm({
    serviced_at: todayIso,
    odometer_km: '' as string | number,
    title: '',
    category: props.defaultCategory || 'routine_service',
    workshop_id: '' as string | number,
    new_workshop_name: '',
    performed_by: '',
    invoice_number: '',
    labour_cost: '' as string | number,
    parts_cost: '' as string | number,
    total_cost: '' as string | number,
    gst_included: true,
    summary: '',
    recommendations: '',
    completed_schedule_ids: [] as number[],
    update_wof_expires_at: '',
    items: [] as EditableItem[],
    attachments: [] as File[],
    attachment_categories: [] as AttachmentCategory[],
    attachment_captions: [] as string[],
});

const queuedAttachments = ref<QueuedAttachment[]>([]);
const fileInputRef = ref<HTMLInputElement | null>(null);
const cameraInputRef = ref<HTMLInputElement | null>(null);

const gstPortion = computed(() => {
    const total = Number.parseFloat(String(form.total_cost));
    if (Number.isNaN(total) || total <= 0 || !form.gst_included) {
        return null;
    }
    // NZ GST is 15% => GST portion of GST-inclusive price is 3/23
    return (total * 3) / 23;
});

const hasValidationErrors = computed(() => Object.keys(form.errors).length > 0);

function addBlankItem() {
    form.items.push({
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
        warranty_months: '',
        warranty_km: '',
    });
}

function addPresetItem(preset: Omit<ServiceItemRecord, 'id'>) {
    form.items.push({
        _key: nextKey++,
        ...preset,
    });
}

function removeItem(index: number) {
    form.items.splice(index, 1);
}

function recalcItemTotal(item: EditableItem) {
    const qty = Number.parseFloat(String(item.quantity));
    const unit = Number.parseFloat(String(item.unit_cost));
    if (!Number.isNaN(qty) && !Number.isNaN(unit)) {
        item.total_cost = (qty * unit).toFixed(2);
    }
}

function autoSumCosts() {
    if (form.items.length === 0) {
        const labour = Number.parseFloat(String(form.labour_cost)) || 0;
        const parts = Number.parseFloat(String(form.parts_cost)) || 0;
        if (labour > 0 || parts > 0) {
            form.total_cost = (labour + parts).toFixed(2);
        }
        return;
    }

    let labour = 0;
    let parts = 0;
    let fees = 0;

    for (const item of form.items) {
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

    if (labour > 0) form.labour_cost = labour.toFixed(2);
    if (parts > 0) form.parts_cost = parts.toFixed(2);
    const grandTotal = labour + parts + fees;
    if (grandTotal > 0) form.total_cost = grandTotal.toFixed(2);
}

function toggleSchedule(id: number) {
    const idx = form.completed_schedule_ids.indexOf(id);
    if (idx === -1) {
        form.completed_schedule_ids.push(id);
    } else {
        form.completed_schedule_ids.splice(idx, 1);
    }
}

function setWofExpiryMonths(months: number) {
    const base = form.serviced_at ? new Date(`${form.serviced_at}T00:00:00`) : new Date();
    if (Number.isNaN(base.getTime())) return;
    base.setMonth(base.getMonth() + months);
    form.update_wof_expires_at = base.toISOString().slice(0, 10);
}

function addFiles(files: FileList | null, defaultCategory: AttachmentCategory = 'invoice') {
    if (!files) return;
    const remainingSlots = Math.max(0, 12 - queuedAttachments.value.length);
    const incoming = Array.from(files).slice(0, remainingSlots);

    for (const file of incoming) {
        const isImage = file.type.startsWith('image/');
        queuedAttachments.value.push({
            _key: nextKey++,
            file,
            previewUrl: isImage ? URL.createObjectURL(file) : null,
            isImage,
            category: defaultCategory,
            caption: '',
        });
    }
}

function handleFileInputChange(event: Event, defaultCategory: AttachmentCategory) {
    const target = event.target as HTMLInputElement;
    addFiles(target.files, defaultCategory);
    target.value = '';
}

function removeQueuedAttachment(index: number) {
    const [removed] = queuedAttachments.value.splice(index, 1);
    if (removed?.previewUrl) {
        URL.revokeObjectURL(removed.previewUrl);
    }
}

function formatFileSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function nullableNumber(val: string | number | null | undefined): number | null {
    if (val === '' || val === null || val === undefined) return null;
    const n = Number(val);
    return Number.isNaN(n) ? null : n;
}

function submit() {
    form.attachments = queuedAttachments.value.map((a) => a.file);
    form.attachment_categories = queuedAttachments.value.map((a) => a.category);
    form.attachment_captions = queuedAttachments.value.map((a) => a.caption);

    const hasFiles = form.attachments.length > 0;

    form.transform((data) => ({
        ...data,
        odometer_km: nullableNumber(data.odometer_km),
        workshop_id: data.workshop_id === '' ? null : Number(data.workshop_id),
        new_workshop_name: data.workshop_id === '' ? data.new_workshop_name.trim() || null : null,
        labour_cost: nullableNumber(data.labour_cost),
        parts_cost: nullableNumber(data.parts_cost),
        total_cost: nullableNumber(data.total_cost),
        update_wof_expires_at: data.update_wof_expires_at || null,
        items: data.items
            .filter((item) => item.name.trim() !== '')
            .map((item) => ({
                item_type: item.item_type,
                category: item.category || null,
                name: item.name.trim(),
                brand: item.brand?.trim() || null,
                part_number: item.part_number?.trim() || null,
                specification: item.specification?.trim() || null,
                quantity: nullableNumber(item.quantity) ?? 1,
                unit: item.unit?.trim() || null,
                unit_cost: nullableNumber(item.unit_cost),
                total_cost: nullableNumber(item.total_cost),
                warranty_months: nullableNumber(item.warranty_months),
                warranty_km: nullableNumber(item.warranty_km),
            })),
    })).post(serviceEventsStore.url(props.vehicle.id), {
        forceFormData: hasFiles,
    });
}

onUnmounted(() => {
    for (const att of queuedAttachments.value) {
        if (att.previewUrl) {
            URL.revokeObjectURL(att.previewUrl);
        }
    }
});
</script>

<template>
    <Head :title="`Log Service · ${vehicle.plate}`" />

    <AppLayout>
        <div class="min-w-0 space-y-5">
            <!-- Header -->
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 space-y-1">
                    <Link
                        :href="vehiclesShow.url(vehicle.id)"
                        class="inline-flex min-h-9 items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        <ArrowLeft class="size-4" />
                        Back to {{ vehicle.display_name }}
                    </Link>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-tight">Log Service Entry</h1>
                        <Badge variant="outline" class="font-mono text-xs tracking-wider">
                            {{ vehicle.plate }}
                        </Badge>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        Record maintenance, parts, NZ costs, completed schedules, and attach invoices or photos.
                    </p>
                </div>
            </div>

            <!-- Error Banner -->
            <div
                v-if="hasValidationErrors"
                class="rounded-lg border border-destructive/40 bg-destructive/10 px-4 py-3 text-sm text-destructive"
            >
                <p class="font-medium">Please fix the highlighted fields before saving:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                    <li v-for="(msg, field) in form.errors" :key="field">{{ msg }}</li>
                </ul>
            </div>

            <form class="space-y-5" @submit.prevent="submit">
                <!-- 1. Core Service Details -->
                <Card class="p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <Wrench class="size-4 text-emerald-600 dark:text-emerald-400" />
                        <h2 class="text-base font-semibold">Core Service Details</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="space-y-1.5">
                            <Label for="serviced_at">Service Date *</Label>
                            <Input id="serviced_at" v-model="form.serviced_at" type="date" required />
                            <p v-if="form.errors.serviced_at" class="text-xs text-destructive">
                                {{ form.errors.serviced_at }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <Label for="odometer_km">Odometer (km)</Label>
                                <button
                                    v-if="vehicle.latest_km !== null"
                                    type="button"
                                    class="text-xs font-medium text-emerald-600 hover:underline dark:text-emerald-400 cursor-pointer"
                                    @click="form.odometer_km = vehicle.latest_km"
                                >
                                    Latest: {{ formatKm(vehicle.latest_km) }}
                                </button>
                            </div>
                            <Input
                                id="odometer_km"
                                v-model="form.odometer_km"
                                type="number"
                                inputmode="numeric"
                                min="0"
                                max="5000000"
                                :placeholder="vehicle.latest_km ? String(vehicle.latest_km) : 'e.g. 124500'"
                            />
                            <p v-if="form.errors.odometer_km" class="text-xs text-destructive">
                                {{ form.errors.odometer_km }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="category">Category *</Label>
                            <Select id="category" v-model="form.category" required>
                                <option v-for="cat in SERVICE_CATEGORIES" :key="cat.value" :value="cat.value">
                                    {{ cat.label }}
                                </option>
                            </Select>
                            <p v-if="form.errors.category" class="text-xs text-destructive">
                                {{ form.errors.category }}
                            </p>
                        </div>

                        <div class="space-y-1.5 sm:col-span-2 lg:col-span-3">
                            <Label for="title">Service Title *</Label>
                            <Input
                                id="title"
                                v-model="form.title"
                                type="text"
                                required
                                maxlength="200"
                                placeholder="e.g. 120,000km Oil & Filter Service + WOF"
                            />
                            <p v-if="form.errors.title" class="text-xs text-destructive">{{ form.errors.title }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="workshop_id">Workshop</Label>
                            <Select id="workshop_id" v-model="form.workshop_id">
                                <option value="">— Select saved workshop —</option>
                                <option v-for="w in workshops" :key="w.id" :value="w.id">
                                    {{ w.name }}
                                </option>
                            </Select>
                            <p v-if="form.errors.workshop_id" class="text-xs text-destructive">
                                {{ form.errors.workshop_id }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="new_workshop_name">Or Enter New Workshop / DIY</Label>
                            <Input
                                id="new_workshop_name"
                                v-model="form.new_workshop_name"
                                type="text"
                                maxlength="150"
                                :disabled="form.workshop_id !== ''"
                                placeholder="e.g. VTNZ, Pit Stop, or DIY"
                            />
                            <p v-if="form.workshop_id !== ''" class="text-[11px] text-muted-foreground">
                                Clear saved workshop above to create a new one.
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="performed_by">Performed By</Label>
                            <Input
                                id="performed_by"
                                v-model="form.performed_by"
                                type="text"
                                maxlength="150"
                                placeholder="Technician name or Self"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="invoice_number">Invoice / Job Number</Label>
                            <Input
                                id="invoice_number"
                                v-model="form.invoice_number"
                                type="text"
                                maxlength="80"
                                placeholder="e.g. INV-20481"
                            />
                        </div>
                    </div>
                </Card>

                <!-- 2. NZ Cost Breakdown -->
                <Card class="p-5">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Calculator class="size-4 text-emerald-600 dark:text-emerald-400" />
                            <h2 class="text-base font-semibold">NZ Cost Breakdown (NZD)</h2>
                        </div>
                        <Button type="button" variant="outline" size="sm" @click="autoSumCosts">
                            <Sparkles class="size-3.5" />
                            Auto-sum from items
                        </Button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="space-y-1.5">
                            <Label for="labour_cost">Labour Cost ($)</Label>
                            <Input
                                id="labour_cost"
                                v-model="form.labour_cost"
                                type="number"
                                inputmode="decimal"
                                step="0.01"
                                min="0"
                                placeholder="0.00"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="parts_cost">Parts & Consumables ($)</Label>
                            <Input
                                id="parts_cost"
                                v-model="form.parts_cost"
                                type="number"
                                inputmode="decimal"
                                step="0.01"
                                min="0"
                                placeholder="0.00"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="total_cost">Total Cost ($)</Label>
                            <Input
                                id="total_cost"
                                v-model="form.total_cost"
                                type="number"
                                inputmode="decimal"
                                step="0.01"
                                min="0"
                                placeholder="0.00"
                            />
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-muted/50 px-3.5 py-2.5">
                        <label class="inline-flex min-h-9 cursor-pointer items-center gap-2.5 text-sm font-medium">
                            <input
                                v-model="form.gst_included"
                                type="checkbox"
                                class="size-4 rounded border-input accent-emerald-600"
                            />
                            <span>Includes NZ 15% GST</span>
                        </label>
                        <span v-if="gstPortion !== null" class="text-xs text-muted-foreground">
                            GST component: <strong class="text-foreground">{{ formatNzd(gstPortion) }}</strong>
                        </span>
                    </div>
                </Card>

                <!-- 3. Structured Parts & Consumables Builder -->
                <Card class="p-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold">Parts, Consumables & Line Items</h2>
                            <p class="text-xs text-muted-foreground">
                                Track exact oil specs, filter part numbers, and part warranties for future services.
                            </p>
                        </div>
                        <Button type="button" variant="outline" size="sm" @click="addBlankItem">
                            <Plus class="size-4" />
                            Add Line Item
                        </Button>
                    </div>

                    <!-- Quick-add presets -->
                    <div class="mb-4 flex flex-wrap items-center gap-1.5">
                        <span class="mr-1 text-xs font-medium text-muted-foreground">Quick add:</span>
                        <button
                            v-for="preset in QUICK_PRESETS"
                            :key="preset.label"
                            type="button"
                            class="inline-flex min-h-9 items-center gap-1 rounded-md border border-border bg-background px-2.5 py-1 text-xs font-medium transition-colors hover:bg-accent hover:text-accent-foreground cursor-pointer md:min-h-7"
                            @click="addPresetItem(preset.item)"
                        >
                            <Plus class="size-3 text-emerald-600 dark:text-emerald-400" />
                            {{ preset.label }}
                        </button>
                    </div>

                    <div
                        v-if="form.items.length === 0"
                        class="rounded-lg border border-dashed border-border px-4 py-6 text-center text-sm text-muted-foreground"
                    >
                        No line items yet. Use a quick-add preset above or click <strong>Add Line Item</strong>.
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="(item, idx) in form.items"
                            :key="item._key"
                            class="rounded-lg border border-border bg-muted/20 p-3.5"
                        >
                            <div class="mb-3 flex items-center justify-between gap-2">
                                <Badge variant="secondary">Item #{{ idx + 1 }}</Badge>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                    @click="removeItem(idx)"
                                >
                                    <Trash2 class="size-3.5" />
                                    Remove
                                </Button>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
                                <div class="space-y-1 lg:col-span-3">
                                    <Label class="text-xs">Type</Label>
                                    <Select v-model="item.item_type">
                                        <option v-for="t in ITEM_TYPES" :key="t.value" :value="t.value">
                                            {{ t.label }}
                                        </option>
                                    </Select>
                                </div>

                                <div class="space-y-1 lg:col-span-5">
                                    <Label class="text-xs">Item Name *</Label>
                                    <Input
                                        v-model="item.name"
                                        type="text"
                                        required
                                        placeholder="e.g. Castrol Edge Engine Oil"
                                    />
                                </div>

                                <div class="space-y-1 lg:col-span-4">
                                    <Label class="text-xs">Specification</Label>
                                    <Input
                                        v-model="item.specification"
                                        type="text"
                                        placeholder="e.g. 5W-30 Full Synthetic"
                                    />
                                </div>

                                <div class="space-y-1 lg:col-span-3">
                                    <Label class="text-xs">Brand</Label>
                                    <Input v-model="item.brand" type="text" placeholder="e.g. Ryco, Castrol" />
                                </div>

                                <div class="space-y-1 lg:col-span-3">
                                    <Label class="text-xs">Part Number / SKU</Label>
                                    <Input v-model="item.part_number" type="text" placeholder="e.g. Z418" />
                                </div>

                                <div class="grid grid-cols-2 gap-2 lg:col-span-3">
                                    <div class="space-y-1">
                                        <Label class="text-xs">Qty</Label>
                                        <Input
                                            v-model="item.quantity"
                                            type="number"
                                            inputmode="decimal"
                                            step="0.01"
                                            min="0"
                                            @change="recalcItemTotal(item)"
                                        />
                                    </div>
                                    <div class="space-y-1">
                                        <Label class="text-xs">Unit</Label>
                                        <Input
                                            v-model="item.unit"
                                            type="text"
                                            list="service-unit-options"
                                            placeholder="L / each"
                                        />
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-2 lg:col-span-3">
                                    <div class="space-y-1">
                                        <Label class="text-xs">Unit $</Label>
                                        <Input
                                            v-model="item.unit_cost"
                                            type="number"
                                            inputmode="decimal"
                                            step="0.01"
                                            min="0"
                                            placeholder="0.00"
                                            @change="recalcItemTotal(item)"
                                        />
                                    </div>
                                    <div class="space-y-1">
                                        <Label class="text-xs">Total $</Label>
                                        <Input
                                            v-model="item.total_cost"
                                            type="number"
                                            inputmode="decimal"
                                            step="0.01"
                                            min="0"
                                            placeholder="0.00"
                                        />
                                    </div>
                                </div>

                                <div class="space-y-1 lg:col-span-3">
                                    <Label class="text-xs">Warranty (months)</Label>
                                    <Input
                                        v-model="item.warranty_months"
                                        type="number"
                                        inputmode="numeric"
                                        min="0"
                                        max="240"
                                        placeholder="e.g. 12"
                                    />
                                </div>

                                <div class="space-y-1 lg:col-span-3">
                                    <Label class="text-xs">Warranty (km)</Label>
                                    <Input
                                        v-model="item.warranty_km"
                                        type="number"
                                        inputmode="numeric"
                                        min="0"
                                        max="1000000"
                                        placeholder="e.g. 20000"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <datalist id="service-unit-options">
                        <option value="L" />
                        <option value="each" />
                        <option value="set" />
                        <option value="hrs" />
                    </datalist>
                </Card>

                <!-- 4. Summary & Mechanic Recommendations -->
                <Card class="p-5">
                    <h2 class="mb-4 text-base font-semibold">Work Summary & Mechanic Advisories</h2>
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="summary">Summary of Work Completed</Label>
                            <Textarea
                                id="summary"
                                v-model="form.summary"
                                rows="4"
                                placeholder="Describe work completed, inspection checks, fluid top-ups, etc."
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="recommendations">Mechanic Recommendations / Advisories</Label>
                            <Textarea
                                id="recommendations"
                                v-model="form.recommendations"
                                rows="4"
                                placeholder="e.g. Rear tyres at 3mm, front brake pads due within 10,000km..."
                            />
                        </div>
                    </div>
                </Card>

                <!-- 5. Maintenance Schedules Completed & WOF Expiry Update -->
                <Card class="p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <CheckSquare class="size-4 text-emerald-600 dark:text-emerald-400" />
                        <h2 class="text-base font-semibold">Update Maintenance Schedules & NZ Compliance</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <!-- Schedules checklist -->
                        <div class="space-y-2.5">
                            <Label>Maintenance Schedules Completed</Label>
                            <p class="text-xs text-muted-foreground">
                                Tick any scheduled items completed during this service to auto-update their last completed date and odometer.
                            </p>

                            <div
                                v-if="schedules.length === 0"
                                class="rounded-lg border border-dashed border-border p-3 text-xs text-muted-foreground"
                            >
                                No active maintenance schedules configured for this vehicle yet.
                            </div>

                            <div v-else class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <label
                                    v-for="sched in schedules"
                                    :key="sched.id"
                                    :class="[
                                        'flex min-h-11 cursor-pointer items-center gap-2.5 rounded-lg border px-3 py-2 text-sm transition-colors',
                                        form.completed_schedule_ids.includes(sched.id)
                                            ? 'border-emerald-500/60 bg-emerald-500/10'
                                            : 'border-border bg-background hover:bg-muted/50',
                                    ]"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="form.completed_schedule_ids.includes(sched.id)"
                                        class="size-4 shrink-0 rounded border-input accent-emerald-600"
                                        @change="toggleSchedule(sched.id)"
                                    />
                                    <span class="min-w-0 truncate font-medium">{{ sched.name }}</span>
                                </label>
                            </div>
                        </div>

                        <!-- WOF expiry update -->
                        <div class="space-y-2.5">
                            <Label for="update_wof_expires_at">Update WOF Expiry Date (Optional)</Label>
                            <p class="text-xs text-muted-foreground">
                                Passed a WOF inspection today? Set the new expiry date here to update the vehicle record automatically.
                            </p>
                            <Input
                                id="update_wof_expires_at"
                                v-model="form.update_wof_expires_at"
                                type="date"
                            />
                            <div class="flex flex-wrap gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="setWofExpiryMonths(6)"
                                >
                                    +6 months
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="setWofExpiryMonths(12)"
                                >
                                    +12 months
                                </Button>
                                <Button
                                    v-if="form.update_wof_expires_at"
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="form.update_wof_expires_at = ''"
                                >
                                    Clear
                                </Button>
                            </div>
                        </div>
                    </div>
                </Card>

                <!-- 6. Attachments Uploader -->
                <Card class="p-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Paperclip class="size-4 text-emerald-600 dark:text-emerald-400" />
                            <div>
                                <h2 class="text-base font-semibold">Invoices, Photos & Workshop Notes</h2>
                                <p class="text-xs text-muted-foreground">
                                    Attach up to 12 images or PDFs (max 20 MB each).
                                </p>
                            </div>
                        </div>
                        <span class="text-xs text-muted-foreground">{{ queuedAttachments.length }} / 12 files</span>
                    </div>

                    <input
                        ref="fileInputRef"
                        type="file"
                        accept="image/*,application/pdf"
                        multiple
                        class="hidden"
                        @change="handleFileInputChange($event, 'invoice')"
                    />
                    <input
                        ref="cameraInputRef"
                        type="file"
                        accept="image/*"
                        capture="environment"
                        class="hidden"
                        @change="handleFileInputChange($event, 'photo')"
                    />

                    <div class="flex flex-wrap gap-2.5">
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="queuedAttachments.length >= 12"
                            @click="fileInputRef?.click()"
                        >
                            <Upload class="size-4" />
                            Choose Photos / PDFs
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="queuedAttachments.length >= 12"
                            @click="cameraInputRef?.click()"
                        >
                            <Camera class="size-4" />
                            Take Photo
                        </Button>
                    </div>

                    <div v-if="queuedAttachments.length > 0" class="mt-4 space-y-3">
                        <div
                            v-for="(att, idx) in queuedAttachments"
                            :key="att._key"
                            class="flex flex-col gap-3 rounded-lg border border-border bg-muted/20 p-3 sm:flex-row sm:items-center"
                        >
                            <div class="flex items-center gap-3 sm:w-56 sm:shrink-0">
                                <img
                                    v-if="att.isImage && att.previewUrl"
                                    :src="att.previewUrl"
                                    :alt="att.file.name"
                                    class="size-14 shrink-0 rounded-md border border-border object-cover"
                                />
                                <div
                                    v-else
                                    class="flex size-14 shrink-0 items-center justify-center rounded-md border border-border bg-muted text-muted-foreground"
                                >
                                    <FileText class="size-6" />
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium">{{ att.file.name }}</p>
                                    <p class="text-xs text-muted-foreground">{{ formatFileSize(att.file.size) }}</p>
                                </div>
                            </div>

                            <div class="grid min-w-0 flex-1 grid-cols-1 gap-2 sm:grid-cols-2">
                                <Select v-model="att.category" aria-label="Attachment category">
                                    <option v-for="c in ATTACHMENT_CATEGORIES" :key="c.value" :value="c.value">
                                        {{ c.label }}
                                    </option>
                                </Select>
                                <Input
                                    v-model="att.caption"
                                    type="text"
                                    maxlength="255"
                                    placeholder="Optional caption..."
                                />
                            </div>

                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="self-end text-destructive hover:bg-destructive/10 hover:text-destructive sm:self-center"
                                aria-label="Remove attachment"
                                @click="removeQueuedAttachment(idx)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </div>
                </Card>

                <!-- Submit Bar -->
                <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                    <Link :href="vehiclesShow.url(vehicle.id)">
                        <Button type="button" variant="outline">Cancel</Button>
                    </Link>
                    <Button
                        type="submit"
                        :disabled="form.processing"
                        class="bg-emerald-600 text-white hover:bg-emerald-700"
                    >
                        <Save class="size-4" />
                        {{ form.processing ? 'Saving...' : 'Save Service Entry' }}
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
