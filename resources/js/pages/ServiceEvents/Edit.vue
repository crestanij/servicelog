<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import Select from '@/components/ui/Select.vue';
import Textarea from '@/components/ui/Textarea.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatNzd } from '@/lib/utils';
import { SERVICE_CATEGORIES, type ServiceItemRecord } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Calculator, Plus, Save, Sparkles, Trash2, Wrench } from '@lucide/vue';
import { show as serviceEventsShow, update as serviceEventsUpdate } from '@routes/service-events';
import { computed } from 'vue';

interface VehicleProp {
    id: number;
    plate: string;
    display_name: string;
}

interface WorkshopOption {
    id: number;
    name: string;
    type: string;
}

interface EditableServiceEvent {
    id: number;
    workshop_id: number | null;
    serviced_at: string;
    odometer_km: number | null;
    title: string;
    category: string;
    performed_by: string | null;
    invoice_number: string | null;
    labour_cost: number | string | null;
    parts_cost: number | string | null;
    total_cost: number | string | null;
    gst_included: boolean;
    summary: string | null;
    recommendations: string | null;
    items?: ServiceItemRecord[];
}

interface EditableItem extends ServiceItemRecord {
    _key: number;
}

const props = defineProps<{
    vehicle: VehicleProp;
    event: EditableServiceEvent;
    workshops: WorkshopOption[];
}>();

const ITEM_TYPES = [
    { value: 'part', label: 'Part' },
    { value: 'consumable', label: 'Consumable' },
    { value: 'labour', label: 'Labour' },
    { value: 'fee', label: 'Fee' },
] as const;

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

function mapInitialItems(items: ServiceItemRecord[] | undefined): EditableItem[] {
    return (items ?? []).map((item) => ({
        _key: nextKey++,
        item_type: item.item_type ?? 'part',
        category: item.category ?? '',
        name: item.name ?? '',
        brand: item.brand ?? '',
        part_number: item.part_number ?? '',
        specification: item.specification ?? '',
        quantity: item.quantity ?? 1,
        unit: item.unit ?? '',
        unit_cost: item.unit_cost ?? '',
        total_cost: item.total_cost ?? '',
        warranty_months: item.warranty_months ?? '',
        warranty_km: item.warranty_km ?? '',
    }));
}

const form = useForm({
    serviced_at: props.event.serviced_at,
    odometer_km: (props.event.odometer_km ?? '') as string | number,
    title: props.event.title,
    category: props.event.category,
    workshop_id: (props.event.workshop_id ?? '') as string | number,
    new_workshop_name: '',
    performed_by: props.event.performed_by ?? '',
    invoice_number: props.event.invoice_number ?? '',
    labour_cost: (props.event.labour_cost ?? '') as string | number,
    parts_cost: (props.event.parts_cost ?? '') as string | number,
    total_cost: (props.event.total_cost ?? '') as string | number,
    gst_included: Boolean(props.event.gst_included),
    summary: props.event.summary ?? '',
    recommendations: props.event.recommendations ?? '',
    items: mapInitialItems(props.event.items),
});

const gstPortion = computed(() => {
    const total = Number.parseFloat(String(form.total_cost));
    if (Number.isNaN(total) || total <= 0 || !form.gst_included) {
        return null;
    }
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

function nullableNumber(val: string | number | null | undefined): number | null {
    if (val === '' || val === null || val === undefined) return null;
    const n = Number(val);
    return Number.isNaN(n) ? null : n;
}

function submit() {
    form.transform((data) => ({
        ...data,
        odometer_km: nullableNumber(data.odometer_km),
        workshop_id: data.workshop_id === '' ? null : Number(data.workshop_id),
        new_workshop_name: data.workshop_id === '' ? data.new_workshop_name.trim() || null : null,
        labour_cost: nullableNumber(data.labour_cost),
        parts_cost: nullableNumber(data.parts_cost),
        total_cost: nullableNumber(data.total_cost),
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
    })).put(serviceEventsUpdate.url(props.event.id));
}
</script>

<template>
    <Head :title="`Edit ${event.title} · ${vehicle.plate}`" />

    <AppLayout>
        <div class="min-w-0 space-y-5">
            <!-- Header -->
            <div class="space-y-1">
                <Link
                    :href="serviceEventsShow.url(event.id)"
                    class="inline-flex min-h-9 items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                >
                    <ArrowLeft class="size-4" />
                    Back to Service Entry
                </Link>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl font-bold tracking-tight">Edit Service Entry</h1>
                    <Badge variant="outline" class="font-mono text-xs tracking-wider">
                        {{ vehicle.plate }}
                    </Badge>
                </div>
                <p class="text-sm text-muted-foreground">{{ vehicle.display_name }}</p>
            </div>

            <!-- Error Banner -->
            <div
                v-if="hasValidationErrors"
                class="rounded-lg border border-destructive/40 bg-destructive/10 px-4 py-3 text-sm text-destructive"
            >
                <p class="font-medium">Please fix the following errors before saving:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                    <li v-for="(msg, field) in form.errors" :key="field">{{ msg }}</li>
                </ul>
            </div>

            <form class="space-y-5" @submit.prevent="submit">
                <!-- Core Details -->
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
                            <Label for="odometer_km">Odometer (km)</Label>
                            <Input
                                id="odometer_km"
                                v-model="form.odometer_km"
                                type="number"
                                inputmode="numeric"
                                min="0"
                                max="5000000"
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
                        </div>

                        <div class="space-y-1.5 sm:col-span-2 lg:col-span-3">
                            <Label for="title">Service Title *</Label>
                            <Input id="title" v-model="form.title" type="text" required maxlength="200" />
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
                        </div>

                        <div class="space-y-1.5">
                            <Label for="performed_by">Performed By</Label>
                            <Input id="performed_by" v-model="form.performed_by" type="text" maxlength="150" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="invoice_number">Invoice / Job Number</Label>
                            <Input id="invoice_number" v-model="form.invoice_number" type="text" maxlength="80" />
                        </div>
                    </div>
                </Card>

                <!-- NZ Cost Breakdown -->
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

                <!-- Parts & Consumables -->
                <Card class="p-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold">Parts, Consumables & Line Items</h2>
                            <p class="text-xs text-muted-foreground">
                                Add, edit, or remove itemized parts, fluids, labour, and fees.
                            </p>
                        </div>
                        <Button type="button" variant="outline" size="sm" @click="addBlankItem">
                            <Plus class="size-4" />
                            Add Line Item
                        </Button>
                    </div>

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
                        No line items recorded. Click <strong>Add Line Item</strong> or choose a quick preset above.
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
                                    <Input v-model="item.name" type="text" required />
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
                                    <Input v-model="item.brand" type="text" />
                                </div>

                                <div class="space-y-1 lg:col-span-3">
                                    <Label class="text-xs">Part Number / SKU</Label>
                                    <Input v-model="item.part_number" type="text" />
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
                                            list="edit-unit-options"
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
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <datalist id="edit-unit-options">
                        <option value="L" />
                        <option value="each" />
                        <option value="set" />
                        <option value="hrs" />
                    </datalist>
                </Card>

                <!-- Summary & Recommendations -->
                <Card class="p-5">
                    <h2 class="mb-4 text-base font-semibold">Work Summary & Mechanic Advisories</h2>
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="summary">Summary of Work Completed</Label>
                            <Textarea id="summary" v-model="form.summary" rows="4" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="recommendations">Mechanic Recommendations / Advisories</Label>
                            <Textarea id="recommendations" v-model="form.recommendations" rows="4" />
                        </div>
                    </div>
                </Card>

                <!-- Actions -->
                <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                    <Link :href="serviceEventsShow.url(event.id)">
                        <Button type="button" variant="outline">Cancel</Button>
                    </Link>
                    <Button
                        type="submit"
                        :disabled="form.processing"
                        class="bg-emerald-600 text-white hover:bg-emerald-700"
                    >
                        <Save class="size-4" />
                        {{ form.processing ? 'Updating...' : 'Save Changes' }}
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
