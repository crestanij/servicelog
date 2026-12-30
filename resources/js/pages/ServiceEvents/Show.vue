<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Dialog from '@/components/ui/Dialog.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import Select from '@/components/ui/Select.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatKm, formatNzDate, formatNzd } from '@/lib/utils';
import { SERVICE_CATEGORIES, type ServiceAttachmentRecord, type ServiceItemRecord } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    Calendar,
    Camera,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Download,
    ExternalLink,
    FileText,
    Gauge,
    Image as ImageIcon,
    MapPin,
    Paperclip,
    Pencil,
    Phone,
    Receipt,
    RotateCcw,
    Trash2,
    Upload,
    User,
    Wrench,
} from '@lucide/vue';
import {
    destroy as attachmentsDestroy,
    show as attachmentsShow,
    store as attachmentsStore,
    thumbnail as attachmentsThumbnail,
} from '@routes/attachments';
import {
    destroy as serviceEventsDestroy,
    edit as serviceEventsEdit,
    toggleRecommendation as serviceEventsToggleRecommendation,
} from '@routes/service-events';
import { show as vehiclesShow } from '@routes/vehicles';
import { computed, ref } from 'vue';

interface VehicleSummaryProp {
    id: number;
    plate: string;
    display_name: string;
}

interface WorkshopDetail {
    id: number;
    name: string;
    type: string;
    phone?: string | null;
    address?: string | null;
}

interface ServiceEventDetail {
    id: number;
    serviced_at: string;
    odometer_km: number | null;
    title: string;
    category: string;
    workshop: WorkshopDetail | null;
    performed_by: string | null;
    invoice_number: string | null;
    labour_cost: number | null;
    parts_cost: number | null;
    total_cost: number | null;
    gst_included: boolean;
    summary: string | null;
    recommendations: string | null;
    recommendations_resolved: boolean;
    created_by_name: string | null;
    items: ServiceItemRecord[];
    attachments: ServiceAttachmentRecord[];
}

type AttachmentCategory = ServiceAttachmentRecord['category'];

const props = defineProps<{
    vehicle: VehicleSummaryProp;
    event: ServiceEventDetail;
}>();

const ATTACHMENT_CATEGORY_LABELS: Record<AttachmentCategory, string> = {
    invoice: 'Invoice',
    logbook_page: 'Logbook Page',
    workshop_note: 'Workshop Note',
    photo: 'Photo',
    receipt: 'Receipt',
};

const ITEM_TYPE_META: Record<
    ServiceItemRecord['item_type'],
    { label: string; variant: 'default' | 'secondary' | 'outline' | 'success' | 'warning' }
> = {
    part: { label: 'Part', variant: 'default' },
    consumable: { label: 'Consumable', variant: 'success' },
    labour: { label: 'Labour', variant: 'secondary' },
    fee: { label: 'Fee', variant: 'warning' },
};

const categoryLabel = computed(() => {
    const found = SERVICE_CATEGORIES.find((c) => c.value === props.event.category);
    return found ? found.label : props.event.category;
});

const gstPortion = computed(() => {
    if (!props.event.gst_included || !props.event.total_cost || props.event.total_cost <= 0) {
        return null;
    }
    return (props.event.total_cost * 3) / 23;
});

// Delete service event dialog
const deleteEventDialogOpen = ref(false);
const deletingEvent = ref(false);

function confirmDeleteEvent() {
    deletingEvent.value = true;
    router.delete(serviceEventsDestroy.url(props.event.id), {
        onFinish: () => {
            deletingEvent.value = false;
            deleteEventDialogOpen.value = false;
        },
    });
}

// Toggle recommendation resolved
const togglingRecommendation = ref(false);
function handleToggleRecommendation() {
    togglingRecommendation.value = true;
    router.patch(
        serviceEventsToggleRecommendation.url(props.event.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                togglingRecommendation.value = false;
            },
        },
    );
}

// Gallery filter & Lightbox
const selectedCategory = ref<'all' | AttachmentCategory>('all');

const availableCategories = computed(() => {
    const counts = new Map<AttachmentCategory, number>();
    for (const att of props.event.attachments) {
        counts.set(att.category, (counts.get(att.category) ?? 0) + 1);
    }
    return Array.from(counts.entries()).map(([value, count]) => ({
        value,
        label: ATTACHMENT_CATEGORY_LABELS[value] ?? value,
        count,
    }));
});

const filteredAttachments = computed(() => {
    if (selectedCategory.value === 'all') return props.event.attachments;
    return props.event.attachments.filter((att) => att.category === selectedCategory.value);
});

const imageAttachments = computed(() => props.event.attachments.filter((att) => att.is_image));

const lightboxAttachment = ref<ServiceAttachmentRecord | null>(null);
const lightboxOpen = computed({
    get: () => lightboxAttachment.value !== null,
    set: (val: boolean) => {
        if (!val) lightboxAttachment.value = null;
    },
});

const currentLightboxIndex = computed(() => {
    if (!lightboxAttachment.value) return -1;
    return imageAttachments.value.findIndex((a) => a.id === lightboxAttachment.value?.id);
});

function openLightbox(att: ServiceAttachmentRecord) {
    lightboxAttachment.value = att;
}

function stepLightbox(delta: number) {
    const images = imageAttachments.value;
    if (images.length <= 1 || currentLightboxIndex.value === -1) return;
    const nextIdx = (currentLightboxIndex.value + delta + images.length) % images.length;
    lightboxAttachment.value = images[nextIdx];
}

const deletingAttachmentId = ref<number | null>(null);
function deleteAttachment(att: ServiceAttachmentRecord) {
    if (!window.confirm(`Delete "${att.original_filename}"? This cannot be undone.`)) {
        return;
    }
    deletingAttachmentId.value = att.id;
    router.delete(attachmentsDestroy.url(att.id), {
        preserveScroll: true,
        onSuccess: () => {
            if (lightboxAttachment.value?.id === att.id) {
                lightboxAttachment.value = null;
            }
        },
        onFinish: () => {
            deletingAttachmentId.value = null;
        },
    });
}

// Inline attachment uploader
const uploadForm = useForm({
    files: [] as File[],
    category: 'photo' as AttachmentCategory,
    caption: '',
});

const uploadInputRef = ref<HTMLInputElement | null>(null);
const uploadCameraRef = ref<HTMLInputElement | null>(null);

function handleUploadFilesSelected(event: Event, suggestedCategory?: AttachmentCategory) {
    const target = event.target as HTMLInputElement;
    if (!target.files || target.files.length === 0) return;
    const incoming = Array.from(target.files);
    uploadForm.files = [...uploadForm.files, ...incoming].slice(0, 12);
    if (suggestedCategory) {
        uploadForm.category = suggestedCategory;
    }
    target.value = '';
}

function removeSelectedUploadFile(index: number) {
    uploadForm.files.splice(index, 1);
}

function submitAttachmentUpload() {
    if (uploadForm.files.length === 0) return;
    uploadForm.post(attachmentsStore.url(props.event.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            uploadForm.reset();
        },
    });
}

function formatFileSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function formatWarranty(item: ServiceItemRecord): string {
    const parts: string[] = [];
    if (item.warranty_months) parts.push(`${item.warranty_months} mo`);
    if (item.warranty_km) parts.push(formatKm(item.warranty_km));
    return parts.length > 0 ? parts.join(' / ') : '—';
}
</script>

<template>
    <Head :title="`${event.title} · ${vehicle.plate}`" />

    <AppLayout>
        <div class="min-w-0 space-y-5">
            <!-- Header -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0 space-y-2">
                    <Link
                        :href="vehiclesShow.url(vehicle.id)"
                        class="inline-flex min-h-9 items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        <ArrowLeft class="size-4" />
                        {{ vehicle.display_name }}
                        <Badge variant="outline" class="ml-1 font-mono text-[11px] tracking-wider">
                            {{ vehicle.plate }}
                        </Badge>
                    </Link>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-tight break-words">{{ event.title }}</h1>
                        <Badge variant="secondary">{{ categoryLabel }}</Badge>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-sm text-muted-foreground">
                        <span class="inline-flex items-center gap-1.5">
                            <Calendar class="size-4 shrink-0" />
                            {{ formatNzDate(event.serviced_at) }}
                        </span>
                        <span v-if="event.odometer_km !== null" class="inline-flex items-center gap-1.5">
                            <Gauge class="size-4 shrink-0" />
                            {{ formatKm(event.odometer_km) }}
                        </span>
                        <span v-if="event.workshop" class="inline-flex items-center gap-1.5">
                            <Wrench class="size-4 shrink-0" />
                            {{ event.workshop.name }}
                        </span>
                        <span v-if="event.performed_by" class="inline-flex items-center gap-1.5">
                            <User class="size-4 shrink-0" />
                            {{ event.performed_by }}
                        </span>
                        <span v-if="event.invoice_number" class="inline-flex items-center gap-1.5 font-mono text-xs">
                            <Receipt class="size-4 shrink-0" />
                            #{{ event.invoice_number }}
                        </span>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <Link :href="serviceEventsEdit.url(event.id)">
                        <Button variant="outline">
                            <Pencil class="size-4" />
                            Edit
                        </Button>
                    </Link>
                    <Button
                        variant="outline"
                        class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                        @click="deleteEventDialogOpen = true"
                    >
                        <Trash2 class="size-4" />
                        Delete
                    </Button>
                </div>
            </div>

            <!-- Cost + Summary / Advisories Row -->
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <!-- Cost Summary Card -->
                <Card class="p-5 lg:col-span-4">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-muted-foreground">
                            Cost Summary (NZD)
                        </h2>
                        <Badge :variant="event.gst_included ? 'success' : 'outline'">
                            {{ event.gst_included ? 'GST incl. (15%)' : 'Excl. GST' }}
                        </Badge>
                    </div>

                    <div class="space-y-2.5 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground">Labour</span>
                            <span class="font-medium tabular-nums">
                                {{ event.labour_cost !== null ? formatNzd(event.labour_cost) : '—' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground">Parts & Consumables</span>
                            <span class="font-medium tabular-nums">
                                {{ event.parts_cost !== null ? formatNzd(event.parts_cost) : '—' }}
                            </span>
                        </div>
                        <div class="border-t border-border pt-2.5">
                            <div class="flex items-baseline justify-between">
                                <span class="font-semibold">Total Paid</span>
                                <span class="text-xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">
                                    {{ event.total_cost !== null ? formatNzd(event.total_cost) : '—' }}
                                </span>
                            </div>
                            <p v-if="gstPortion !== null" class="mt-0.5 text-right text-xs text-muted-foreground">
                                Includes {{ formatNzd(gstPortion) }} GST
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="event.workshop && (event.workshop.phone || event.workshop.address)"
                        class="mt-4 space-y-1 border-t border-border pt-3 text-xs text-muted-foreground"
                    >
                        <p class="font-medium text-foreground">{{ event.workshop.name }}</p>
                        <p v-if="event.workshop.phone" class="flex items-center gap-1.5">
                            <Phone class="size-3.5 shrink-0" />
                            {{ event.workshop.phone }}
                        </p>
                        <p v-if="event.workshop.address" class="flex items-center gap-1.5">
                            <MapPin class="size-3.5 shrink-0" />
                            {{ event.workshop.address }}
                        </p>
                    </div>
                </Card>

                <!-- Summary & Mechanic Advisories Card -->
                <Card class="flex flex-col justify-between gap-4 p-5 lg:col-span-8">
                    <div class="space-y-4">
                        <div>
                            <h2 class="mb-1.5 text-sm font-semibold uppercase tracking-wider text-muted-foreground">
                                Work Summary
                            </h2>
                            <p v-if="event.summary" class="whitespace-pre-line text-sm leading-relaxed">
                                {{ event.summary }}
                            </p>
                            <p v-else class="text-sm italic text-muted-foreground">
                                No work summary recorded for this service.
                            </p>
                        </div>

                        <!-- Advisories / Recommendations -->
                        <div
                            v-if="event.recommendations"
                            :class="[
                                'rounded-lg border p-4 transition-colors',
                                event.recommendations_resolved
                                    ? 'border-emerald-500/30 bg-emerald-500/5'
                                    : 'border-amber-500/40 bg-amber-500/10',
                            ]"
                        >
                            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <CheckCircle2
                                        v-if="event.recommendations_resolved"
                                        class="size-4 text-emerald-600 dark:text-emerald-400"
                                    />
                                    <AlertTriangle
                                        v-else
                                        class="size-4 text-amber-600 dark:text-amber-400"
                                    />
                                    <span class="text-sm font-semibold">Mechanic Advisories & Recommendations</span>
                                    <Badge :variant="event.recommendations_resolved ? 'success' : 'warning'">
                                        {{ event.recommendations_resolved ? 'Resolved' : 'Open Advisory' }}
                                    </Badge>
                                </div>

                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    :disabled="togglingRecommendation"
                                    @click="handleToggleRecommendation"
                                >
                                    <template v-if="event.recommendations_resolved">
                                        <RotateCcw class="size-3.5" />
                                        Reopen
                                    </template>
                                    <template v-else>
                                        <CheckCircle2 class="size-3.5" />
                                        Mark Resolved
                                    </template>
                                </Button>
                            </div>
                            <p
                                :class="[
                                    'whitespace-pre-line text-sm leading-relaxed',
                                    event.recommendations_resolved
                                        ? 'text-muted-foreground line-through'
                                        : 'text-foreground',
                                ]"
                            >
                                {{ event.recommendations }}
                            </p>
                        </div>
                    </div>

                    <p v-if="event.created_by_name" class="text-xs text-muted-foreground">
                        Logged by {{ event.created_by_name }}
                    </p>
                </Card>
            </div>

            <!-- Structured Parts & Consumables Table -->
            <Card class="overflow-hidden">
                <div class="flex items-center justify-between border-b border-border px-5 py-4">
                    <div>
                        <h2 class="text-base font-semibold">Parts, Consumables & Line Items</h2>
                        <p class="text-xs text-muted-foreground">
                            {{ event.items.length }} {{ event.items.length === 1 ? 'item' : 'items' }} recorded
                        </p>
                    </div>
                </div>

                <div
                    v-if="event.items.length === 0"
                    class="px-5 py-8 text-center text-sm text-muted-foreground"
                >
                    No itemized parts or consumables were recorded.
                    <Link
                        :href="serviceEventsEdit.url(event.id)"
                        class="ml-1 font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                    >
                        Add line items
                    </Link>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">Type</th>
                                <th class="px-4 py-3 font-medium">Item / Spec / Part #</th>
                                <th class="px-4 py-3 font-medium">Qty</th>
                                <th class="px-4 py-3 font-medium">Warranty</th>
                                <th class="px-4 py-3 text-right font-medium">Unit Cost</th>
                                <th class="px-4 py-3 text-right font-medium">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-for="(item, idx) in event.items" :key="item.id ?? idx" class="hover:bg-muted/20">
                                <td class="px-4 py-3 align-top">
                                    <Badge :variant="ITEM_TYPE_META[item.item_type]?.variant ?? 'outline'">
                                        {{ ITEM_TYPE_META[item.item_type]?.label ?? item.item_type }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <p class="font-medium text-foreground">{{ item.name }}</p>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-xs text-muted-foreground">
                                        <span v-if="item.brand">{{ item.brand }}</span>
                                        <span v-if="item.specification" class="text-foreground/80">
                                            {{ item.specification }}
                                        </span>
                                        <span v-if="item.part_number" class="font-mono">
                                            SKU: {{ item.part_number }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top whitespace-nowrap tabular-nums">
                                    {{ item.quantity }} {{ item.unit ?? '' }}
                                </td>
                                <td class="px-4 py-3 align-top whitespace-nowrap text-xs text-muted-foreground">
                                    {{ formatWarranty(item) }}
                                </td>
                                <td class="px-4 py-3 align-top text-right whitespace-nowrap tabular-nums text-muted-foreground">
                                    {{ item.unit_cost !== null && item.unit_cost !== undefined ? formatNzd(item.unit_cost) : '—' }}
                                </td>
                                <td class="px-4 py-3 align-top text-right whitespace-nowrap font-medium tabular-nums">
                                    {{ item.total_cost !== null && item.total_cost !== undefined ? formatNzd(item.total_cost) : '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>

            <!-- Photos, Invoices & Workshop Notes Gallery -->
            <Card class="p-5 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <Paperclip class="size-4 text-emerald-600 dark:text-emerald-400" />
                        <div>
                            <h2 class="text-base font-semibold">Photos, Invoices & Workshop Notes</h2>
                            <p class="text-xs text-muted-foreground">
                                {{ event.attachments.length }}
                                {{ event.attachments.length === 1 ? 'attachment' : 'attachments' }} stored
                            </p>
                        </div>
                    </div>

                    <!-- Category filter pills -->
                    <div v-if="availableCategories.length > 1" class="flex flex-wrap gap-1.5">
                        <button
                            type="button"
                            :class="[
                                'min-h-9 rounded-md px-2.5 py-1 text-xs font-medium transition-colors cursor-pointer md:min-h-7',
                                selectedCategory === 'all'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'border border-border bg-background text-muted-foreground hover:bg-accent',
                            ]"
                            @click="selectedCategory = 'all'"
                        >
                            All ({{ event.attachments.length }})
                        </button>
                        <button
                            v-for="cat in availableCategories"
                            :key="cat.value"
                            type="button"
                            :class="[
                                'min-h-9 rounded-md px-2.5 py-1 text-xs font-medium transition-colors cursor-pointer md:min-h-7',
                                selectedCategory === cat.value
                                    ? 'bg-primary text-primary-foreground'
                                    : 'border border-border bg-background text-muted-foreground hover:bg-accent',
                            ]"
                            @click="selectedCategory = cat.value"
                        >
                            {{ cat.label }} ({{ cat.count }})
                        </button>
                    </div>
                </div>

                <!-- Grid of Attachments -->
                <div
                    v-if="filteredAttachments.length === 0"
                    class="rounded-lg border border-dashed border-border px-4 py-8 text-center text-sm text-muted-foreground"
                >
                    No photos, invoices, or workshop notes attached yet. Upload them below.
                </div>

                <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="att in filteredAttachments"
                        :key="att.id"
                        class="group flex flex-col overflow-hidden rounded-lg border border-border bg-background"
                    >
                        <!-- Image thumbnail button -->
                        <button
                            v-if="att.is_image"
                            type="button"
                            class="relative aspect-[4/3] w-full overflow-hidden bg-muted text-left focus:outline-none focus:ring-2 focus:ring-ring cursor-pointer"
                            @click="openLightbox(att)"
                        >
                            <img
                                :src="attachmentsThumbnail.url(att.id)"
                                :alt="att.caption || att.original_filename"
                                loading="lazy"
                                class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-105"
                            />
                            <Badge variant="default" class="absolute left-2.5 top-2.5 bg-black/70 text-white">
                                {{ ATTACHMENT_CATEGORY_LABELS[att.category] ?? att.category }}
                            </Badge>
                        </button>

                        <!-- PDF Card -->
                        <a
                            v-else
                            :href="attachmentsShow.url(att.id)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="relative flex aspect-[4/3] w-full flex-col items-center justify-center gap-2 bg-muted/60 p-4 text-center transition-colors hover:bg-muted"
                        >
                            <Badge variant="default" class="absolute left-2.5 top-2.5 bg-black/70 text-white">
                                {{ ATTACHMENT_CATEGORY_LABELS[att.category] ?? att.category }}
                            </Badge>
                            <FileText class="size-10 text-emerald-600 dark:text-emerald-400" />
                            <span class="line-clamp-2 max-w-full text-xs font-medium text-foreground">
                                {{ att.original_filename }}
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs text-emerald-600 dark:text-emerald-400">
                                Open PDF
                                <ExternalLink class="size-3" />
                            </span>
                        </a>

                        <!-- Metadata & actions -->
                        <div class="flex flex-1 flex-col justify-between gap-2 p-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">
                                    {{ att.caption || att.original_filename }}
                                </p>
                                <p class="truncate text-xs text-muted-foreground">
                                    {{ att.original_filename }} · {{ formatFileSize(att.size_bytes) }}
                                </p>
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-1">
                                <a
                                    :href="attachmentsShow.url(att.id)"
                                    :download="att.original_filename"
                                    class="inline-flex min-h-9 items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground"
                                >
                                    <Download class="size-3.5" />
                                    Download
                                </a>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                    :disabled="deletingAttachmentId === att.id"
                                    @click="deleteAttachment(att)"
                                >
                                    <Trash2 class="size-3.5" />
                                    Delete
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Inline Upload Additional Photos / Invoices / Workshop Notes -->
                <div class="border-t border-border pt-5">
                    <h3 class="mb-3 text-sm font-semibold">Upload Additional Photos / Invoices / Workshop Notes</h3>
                    <form class="space-y-3" @submit.prevent="submitAttachmentUpload">
                        <input
                            ref="uploadInputRef"
                            type="file"
                            accept="image/*,application/pdf"
                            multiple
                            class="hidden"
                            @change="handleUploadFilesSelected($event)"
                        />
                        <input
                            ref="uploadCameraRef"
                            type="file"
                            accept="image/*"
                            capture="environment"
                            class="hidden"
                            @change="handleUploadFilesSelected($event, 'photo')"
                        />

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                            <div class="flex flex-wrap gap-2 sm:col-span-4">
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="flex-1"
                                    @click="uploadInputRef?.click()"
                                >
                                    <Upload class="size-4" />
                                    Choose Files
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="flex-1"
                                    @click="uploadCameraRef?.click()"
                                >
                                    <Camera class="size-4" />
                                    Camera
                                </Button>
                            </div>

                            <div class="sm:col-span-3">
                                <Select v-model="uploadForm.category" aria-label="Attachment category">
                                    <option
                                        v-for="(label, val) in ATTACHMENT_CATEGORY_LABELS"
                                        :key="val"
                                        :value="val"
                                    >
                                        {{ label }}
                                    </option>
                                </Select>
                            </div>

                            <div class="sm:col-span-3">
                                <Input
                                    v-model="uploadForm.caption"
                                    type="text"
                                    maxlength="255"
                                    placeholder="Optional caption..."
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <Button
                                    type="submit"
                                    class="w-full bg-emerald-600 text-white hover:bg-emerald-700"
                                    :disabled="uploadForm.processing || uploadForm.files.length === 0"
                                >
                                    {{ uploadForm.processing ? 'Uploading...' : 'Upload' }}
                                </Button>
                            </div>
                        </div>

                        <div v-if="uploadForm.files.length > 0" class="flex flex-wrap gap-2">
                            <span
                                v-for="(file, idx) in uploadForm.files"
                                :key="`${file.name}-${idx}`"
                                class="inline-flex items-center gap-1.5 rounded-md border border-border bg-muted/50 px-2.5 py-1 text-xs"
                            >
                                <ImageIcon v-if="file.type.startsWith('image/')" class="size-3.5 text-emerald-600" />
                                <FileText v-else class="size-3.5 text-muted-foreground" />
                                <span class="max-w-44 truncate">{{ file.name }}</span>
                                <button
                                    type="button"
                                    class="ml-0.5 text-muted-foreground hover:text-destructive cursor-pointer"
                                    aria-label="Remove file"
                                    @click="removeSelectedUploadFile(idx)"
                                >
                                    ×
                                </button>
                            </span>
                        </div>

                        <p v-if="uploadForm.errors.files" class="text-xs text-destructive">
                            {{ uploadForm.errors.files }}
                        </p>
                    </form>
                </div>
            </Card>
        </div>

        <!-- Lightbox Modal -->
        <Dialog
            v-model:open="lightboxOpen"
            :title="lightboxAttachment?.caption || lightboxAttachment?.original_filename || 'Attachment'"
            :description="
                lightboxAttachment
                    ? `${ATTACHMENT_CATEGORY_LABELS[lightboxAttachment.category] ?? lightboxAttachment.category} · ${formatFileSize(lightboxAttachment.size_bytes)}`
                    : undefined
            "
            class="max-w-4xl"
        >
            <div v-if="lightboxAttachment" class="space-y-4">
                <div class="relative flex max-h-[65dvh] items-center justify-center overflow-auto rounded-lg bg-black/90 p-2">
                    <img
                        :src="attachmentsShow.url(lightboxAttachment.id)"
                        :alt="lightboxAttachment.caption || lightboxAttachment.original_filename"
                        class="max-h-[62dvh] max-w-full rounded object-contain"
                    />

                    <button
                        v-if="imageAttachments.length > 1"
                        type="button"
                        class="absolute left-2 top-1/2 inline-flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/60 text-white hover:bg-black/80 cursor-pointer"
                        aria-label="Previous photo"
                        @click="stepLightbox(-1)"
                    >
                        <ChevronLeft class="size-5" />
                    </button>
                    <button
                        v-if="imageAttachments.length > 1"
                        type="button"
                        class="absolute right-2 top-1/2 inline-flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/60 text-white hover:bg-black/80 cursor-pointer"
                        aria-label="Next photo"
                        @click="stepLightbox(1)"
                    >
                        <ChevronRight class="size-5" />
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="truncate text-xs text-muted-foreground">
                        {{ lightboxAttachment.original_filename }}
                        <span v-if="imageAttachments.length > 1">
                            ({{ currentLightboxIndex + 1 }} of {{ imageAttachments.length }})
                        </span>
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            :href="attachmentsShow.url(lightboxAttachment.id)"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <Button type="button" variant="outline" size="sm">
                                <ExternalLink class="size-3.5" />
                                Full Size
                            </Button>
                        </a>
                        <a
                            :href="attachmentsShow.url(lightboxAttachment.id)"
                            :download="lightboxAttachment.original_filename"
                        >
                            <Button type="button" variant="outline" size="sm">
                                <Download class="size-3.5" />
                                Download
                            </Button>
                        </a>
                        <Button
                            type="button"
                            variant="destructive"
                            size="sm"
                            :disabled="deletingAttachmentId === lightboxAttachment.id"
                            @click="deleteAttachment(lightboxAttachment)"
                        >
                            <Trash2 class="size-3.5" />
                            Delete
                        </Button>
                    </div>
                </div>
            </div>
        </Dialog>

        <!-- Delete Service Event Confirmation Dialog -->
        <Dialog
            v-model:open="deleteEventDialogOpen"
            title="Delete Service Entry"
            description="This will permanently delete this service record, its itemized parts, and all attached photos/invoices."
        >
            <div class="flex justify-end gap-2 pt-2">
                <Button type="button" variant="outline" @click="deleteEventDialogOpen = false">Cancel</Button>
                <Button
                    type="button"
                    variant="destructive"
                    :disabled="deletingEvent"
                    @click="confirmDeleteEvent"
                >
                    <Trash2 class="size-4" />
                    {{ deletingEvent ? 'Deleting...' : 'Delete Entry' }}
                </Button>
            </div>
        </Dialog>
    </AppLayout>
</template>
