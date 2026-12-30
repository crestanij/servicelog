<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Dialog from '@/components/ui/Dialog.vue';
import Label from '@/components/ui/Label.vue';
import Select from '@/components/ui/Select.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatNzDate } from '@/lib/utils';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    BookOpen,
    Camera,
    CheckCircle2,
    Clock,
    ExternalLink,
    FileText,
    Loader2,
    Receipt,
    Sparkles,
    Trash2,
    Upload,
    X,
} from '@lucide/vue';
import {
    destroy as ingestionsDestroy,
    show as ingestionsShow,
    store as ingestionsStore,
} from '@routes/ingestions';
import { show as serviceEventsShow } from '@routes/service-events';
import { computed, onUnmounted, ref } from 'vue';

interface IngestionListItem {
    id: number;
    vehicle_id: number | null;
    vehicle_plate: string | null;
    vehicle_name: string | null;
    source_type: 'invoice' | 'handwritten_logbook';
    status: 'pending' | 'processing' | 'ready_for_review' | 'committed' | 'failed';
    ai_driver: string | null;
    confidence_level: 'high' | 'medium' | 'low' | null;
    file_count: number;
    entries_count: number;
    committed_service_event_id: number | null;
    error_message: string | null;
    created_at: string | null;
}

interface VehicleOption {
    id: number;
    plate: string;
    display_name: string;
}

interface SelectedFilePreview {
    _key: number;
    file: File;
    previewUrl: string | null;
    isImage: boolean;
}

const props = defineProps<{
    ingestions: IngestionListItem[];
    vehicles: VehicleOption[];
    aiConfigured: boolean;
    aiDriver: string;
}>();

let nextFileKey = 1;

const form = useForm({
    vehicle_id: '' as string | number,
    source_type: 'invoice' as 'invoice' | 'handwritten_logbook',
    files: [] as File[],
});

const selectedFiles = ref<SelectedFilePreview[]>([]);
const isDragging = ref(false);
const fileInputRef = ref<HTMLInputElement | null>(null);
const cameraInputRef = ref<HTMLInputElement | null>(null);

const discardTarget = ref<IngestionListItem | null>(null);
const discardDialogOpen = computed({
    get: () => discardTarget.value !== null,
    set: (val: boolean) => {
        if (!val) discardTarget.value = null;
    },
});
const discarding = ref(false);

const driverLabel = computed(() => {
    const map: Record<string, string> = {
        gemini: 'Google Gemini Vision',
        openai: 'OpenAI Vision',
        anthropic: 'Anthropic Claude Vision',
        ollama: 'Ollama Local Vision',
    };
    return map[props.aiDriver] ?? props.aiDriver;
});

function addIncomingFiles(fileList: FileList | null) {
    if (!fileList) return;
    const remaining = Math.max(0, 8 - selectedFiles.value.length);
    const incoming = Array.from(fileList).slice(0, remaining);

    for (const file of incoming) {
        const isImage = file.type.startsWith('image/');
        selectedFiles.value.push({
            _key: nextFileKey++,
            file,
            previewUrl: isImage ? URL.createObjectURL(file) : null,
            isImage,
        });
    }
}

function onFileInputChange(event: Event) {
    const target = event.target as HTMLInputElement;
    addIncomingFiles(target.files);
    target.value = '';
}

function onDrop(event: DragEvent) {
    isDragging.value = false;
    addIncomingFiles(event.dataTransfer?.files ?? null);
}

function removeSelectedFile(index: number) {
    const [removed] = selectedFiles.value.splice(index, 1);
    if (removed?.previewUrl) {
        URL.revokeObjectURL(removed.previewUrl);
    }
}

function formatFileSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function submitScan() {
    if (selectedFiles.value.length === 0) return;
    form.files = selectedFiles.value.map((f) => f.file);

    form.transform((data) => ({
        vehicle_id: data.vehicle_id === '' ? null : Number(data.vehicle_id),
        source_type: data.source_type,
        files: data.files,
    })).post(ingestionsStore.url(), {
        forceFormData: true,
    });
}

function confirmDiscard() {
    if (!discardTarget.value) return;
    discarding.value = true;
    router.delete(ingestionsDestroy.url(discardTarget.value.id), {
        preserveScroll: true,
        onFinish: () => {
            discarding.value = false;
            discardTarget.value = null;
        },
    });
}

function statusMeta(status: IngestionListItem['status']): {
    label: string;
    variant: 'default' | 'secondary' | 'destructive' | 'outline' | 'success' | 'warning';
} {
    switch (status) {
        case 'pending':
            return { label: 'Queued', variant: 'secondary' };
        case 'processing':
            return { label: 'Extracting...', variant: 'warning' };
        case 'ready_for_review':
            return { label: 'Ready to Review', variant: 'warning' };
        case 'committed':
            return { label: 'Committed', variant: 'success' };
        case 'failed':
            return { label: 'Extraction Failed', variant: 'destructive' };
        default:
            return { label: status, variant: 'outline' };
    }
}

function confidenceMeta(level: IngestionListItem['confidence_level']): {
    label: string;
    variant: 'success' | 'warning' | 'outline';
} | null {
    if (!level) return null;
    if (level === 'high') return { label: 'High confidence', variant: 'success' };
    if (level === 'medium') return { label: 'Medium confidence', variant: 'warning' };
    return { label: 'Low confidence', variant: 'outline' };
}

onUnmounted(() => {
    for (const f of selectedFiles.value) {
        if (f.previewUrl) {
            URL.revokeObjectURL(f.previewUrl);
        }
    }
});
</script>

<template>
    <Head title="Scan Invoice or Logbook" />

    <AppLayout>
        <div class="min-w-0 space-y-6">
            <!-- Header + AI Vision Status Pill -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0 space-y-1">
                    <h1 class="text-2xl font-bold tracking-tight">Photo & Invoice Capture Hub</h1>
                    <p class="text-sm text-muted-foreground">
                        Snap a NZ garage invoice, PDF receipt, or handwritten service logbook page to extract structured entries.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <Badge :variant="aiConfigured ? 'success' : 'warning'" class="gap-1.5 px-2.5 py-1 text-xs">
                        <Sparkles class="size-3.5" />
                        <span>{{ driverLabel }}</span>
                        <span class="opacity-75">· {{ aiConfigured ? 'Active' : 'Manual Mode' }}</span>
                    </Badge>
                </div>
            </div>

            <!-- Helpful notice when AI Vision API key is not configured yet -->
            <div
                v-if="!aiConfigured"
                class="flex items-start gap-3 rounded-xl border border-amber-500/35 bg-amber-500/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-200"
            >
                <AlertCircle class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                <div class="min-w-0 space-y-0.5">
                    <p class="font-medium">AI Vision API key isn't configured yet ({{ aiDriver }}).</p>
                    <p class="text-xs opacity-90">
                        You can still upload invoices or handwritten logbook photos right now — ServiceLog will open the
                        split-screen viewer with zoom & rotate controls for quick side-by-side entry and automatic attachment!
                    </p>
                </div>
            </div>

            <!-- Mobile-First Capture Card -->
            <Card class="p-5">
                <form class="space-y-5" @submit.prevent="submitScan">
                    <!-- Source Type Selector -->
                    <div class="space-y-2">
                        <Label>What are you scanning?</Label>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <button
                                type="button"
                                :class="[
                                    'flex min-h-20 cursor-pointer items-start gap-3 rounded-xl border p-4 text-left transition-all',
                                    form.source_type === 'invoice'
                                        ? 'border-emerald-600 bg-emerald-500/10 ring-1 ring-emerald-600'
                                        : 'border-border bg-background hover:bg-muted/50',
                                ]"
                                @click="form.source_type = 'invoice'"
                            >
                                <div
                                    :class="[
                                        'flex size-10 shrink-0 items-center justify-center rounded-lg',
                                        form.source_type === 'invoice'
                                            ? 'bg-emerald-600 text-white'
                                            : 'bg-muted text-muted-foreground',
                                    ]"
                                >
                                    <Receipt class="size-5" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold">Commercial Garage Invoice</p>
                                    <p class="mt-0.5 text-xs text-muted-foreground">
                                        Photo or PDF tax invoice with NZ 15% GST, itemized parts, and labour.
                                    </p>
                                </div>
                            </button>

                            <button
                                type="button"
                                :class="[
                                    'flex min-h-20 cursor-pointer items-start gap-3 rounded-xl border p-4 text-left transition-all',
                                    form.source_type === 'handwritten_logbook'
                                        ? 'border-emerald-600 bg-emerald-500/10 ring-1 ring-emerald-600'
                                        : 'border-border bg-background hover:bg-muted/50',
                                ]"
                                @click="form.source_type = 'handwritten_logbook'"
                            >
                                <div
                                    :class="[
                                        'flex size-10 shrink-0 items-center justify-center rounded-lg',
                                        form.source_type === 'handwritten_logbook'
                                            ? 'bg-emerald-600 text-white'
                                            : 'bg-muted text-muted-foreground',
                                    ]"
                                >
                                    <BookOpen class="size-5" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold">Handwritten Logbook Page</p>
                                    <p class="mt-0.5 text-xs text-muted-foreground">
                                        Supports multiple dated service entries on one page — review & commit all at once.
                                    </p>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Optional Vehicle Selector -->
                    <div class="space-y-1.5 sm:max-w-md">
                        <Label for="vehicle_id">Vehicle (Optional)</Label>
                        <Select id="vehicle_id" v-model="form.vehicle_id">
                            <option value="">Auto-detect NZ plate from document</option>
                            <option v-for="v in vehicles" :key="v.id" :value="v.id">
                                {{ v.plate }} — {{ v.display_name }}
                            </option>
                        </Select>
                        <p class="text-xs text-muted-foreground">
                            Leave blank to let AI match your NZ registration plate automatically.
                        </p>
                    </div>

                    <!-- Big Touch-Friendly Upload & Camera Area -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <Label>Photos or PDF Pages (max 8 files)</Label>
                            <span class="text-xs text-muted-foreground">{{ selectedFiles.length }} / 8 selected</span>
                        </div>

                        <input
                            ref="fileInputRef"
                            type="file"
                            accept="image/*,application/pdf"
                            multiple
                            class="hidden"
                            @change="onFileInputChange"
                        />
                        <input
                            ref="cameraInputRef"
                            type="file"
                            accept="image/*"
                            capture="environment"
                            class="hidden"
                            @change="onFileInputChange"
                        />

                        <div
                            :class="[
                                'rounded-xl border-2 border-dashed p-6 text-center transition-colors',
                                isDragging
                                    ? 'border-emerald-600 bg-emerald-500/10'
                                    : 'border-border bg-muted/20 hover:bg-muted/35',
                            ]"
                            @dragover.prevent="isDragging = true"
                            @dragleave.prevent="isDragging = false"
                            @drop.prevent="onDrop"
                        >
                            <div class="mx-auto flex max-w-md flex-col items-center gap-3">
                                <div class="flex size-12 items-center justify-center rounded-full bg-emerald-600/15 text-emerald-600 dark:text-emerald-400">
                                    <Camera class="size-6" />
                                </div>
                                <div>
                                    <p class="text-sm font-semibold">Take a photo or drop invoice / logbook files here</p>
                                    <p class="mt-0.5 text-xs text-muted-foreground">
                                        Supports JPG, PNG, WebP, and PDF up to 20 MB per file. Multi-page invoices supported.
                                    </p>
                                </div>

                                <div class="flex w-full flex-col gap-2.5 pt-1 sm:w-auto sm:flex-row">
                                    <Button
                                        type="button"
                                        size="lg"
                                        class="bg-emerald-600 text-white hover:bg-emerald-700"
                                        :disabled="selectedFiles.length >= 8"
                                        @click="cameraInputRef?.click()"
                                    >
                                        <Camera class="size-4" />
                                        Take Photo
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="lg"
                                        :disabled="selectedFiles.length >= 8"
                                        @click="fileInputRef?.click()"
                                    >
                                        <Upload class="size-4" />
                                        Choose Files / PDF
                                    </Button>
                                </div>
                            </div>
                        </div>

                        <p v-if="form.errors.files" class="text-xs text-destructive">{{ form.errors.files }}</p>

                        <!-- Selected File Previews -->
                        <div
                            v-if="selectedFiles.length > 0"
                            class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4"
                        >
                            <div
                                v-for="(item, idx) in selectedFiles"
                                :key="item._key"
                                class="relative overflow-hidden rounded-lg border border-border bg-background"
                            >
                                <div class="aspect-[4/3] w-full bg-muted">
                                    <img
                                        v-if="item.isImage && item.previewUrl"
                                        :src="item.previewUrl"
                                        :alt="item.file.name"
                                        class="h-full w-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full flex-col items-center justify-center gap-1 p-2 text-muted-foreground"
                                    >
                                        <FileText class="size-7 text-emerald-600 dark:text-emerald-400" />
                                        <span class="text-[11px] font-medium uppercase">PDF</span>
                                    </div>
                                </div>
                                <div class="p-2">
                                    <p class="truncate text-xs font-medium">{{ item.file.name }}</p>
                                    <p class="text-[11px] text-muted-foreground">
                                        Page {{ idx + 1 }} · {{ formatFileSize(item.file.size) }}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    class="absolute right-1.5 top-1.5 inline-flex size-7 items-center justify-center rounded-full bg-black/70 text-white hover:bg-destructive cursor-pointer"
                                    aria-label="Remove file"
                                    @click="removeSelectedFile(idx)"
                                >
                                    <X class="size-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Row -->
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4">
                        <p class="text-xs text-muted-foreground">
                            Original photos & PDFs are saved and can be attached to the created service entry.
                        </p>
                        <Button
                            type="submit"
                            size="lg"
                            class="w-full bg-emerald-600 text-white hover:bg-emerald-700 sm:w-auto"
                            :disabled="form.processing || selectedFiles.length === 0"
                        >
                            <Loader2 v-if="form.processing" class="size-4 animate-spin" />
                            <Sparkles v-else class="size-4" />
                            <span v-if="form.processing">Uploading...</span>
                            <span v-else>{{ aiConfigured ? 'Scan & Extract Entries' : 'Upload & Open Split Review' }}</span>
                        </Button>
                    </div>
                </form>
            </Card>

            <!-- Recent Scans & Drafts -->
            <Card class="overflow-hidden">
                <div class="flex items-center justify-between border-b border-border px-5 py-4">
                    <div>
                        <h2 class="text-base font-semibold">Recent Scans & Drafts</h2>
                        <p class="text-xs text-muted-foreground">
                            Review extracted entries before committing them to a vehicle logbook.
                        </p>
                    </div>
                    <Badge variant="outline">{{ ingestions.length }}</Badge>
                </div>

                <div
                    v-if="ingestions.length === 0"
                    class="px-5 py-10 text-center text-sm text-muted-foreground"
                >
                    No scans yet. Capture an invoice or handwritten logbook page above to get started.
                </div>

                <div v-else class="divide-y divide-border">
                    <div
                        v-for="ing in ingestions"
                        :key="ing.id"
                        class="flex flex-col gap-3 p-4 transition-colors hover:bg-muted/25 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold">
                                    Scan #{{ ing.id }}
                                </span>

                                <Badge :variant="statusMeta(ing.status).variant" class="gap-1">
                                    <Loader2
                                        v-if="ing.status === 'processing'"
                                        class="size-3 animate-spin"
                                    />
                                    <Clock v-else-if="ing.status === 'pending'" class="size-3" />
                                    <CheckCircle2 v-else-if="ing.status === 'committed'" class="size-3" />
                                    <AlertCircle v-else-if="ing.status === 'failed'" class="size-3" />
                                    {{ statusMeta(ing.status).label }}
                                </Badge>

                                <Badge variant="secondary">
                                    {{ ing.source_type === 'handwritten_logbook' ? 'Handwritten Logbook' : 'Garage Invoice' }}
                                </Badge>

                                <Badge
                                    v-if="ing.vehicle_plate"
                                    variant="outline"
                                    class="font-mono text-[11px] tracking-wider"
                                >
                                    {{ ing.vehicle_plate }}
                                </Badge>

                                <Badge
                                    v-if="confidenceMeta(ing.confidence_level)"
                                    :variant="confidenceMeta(ing.confidence_level)!.variant"
                                >
                                    {{ confidenceMeta(ing.confidence_level)!.label }}
                                </Badge>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                                <span v-if="ing.vehicle_name" class="font-medium text-foreground">
                                    {{ ing.vehicle_name }}
                                </span>
                                <span v-else>Unassigned vehicle</span>
                                <span>{{ ing.file_count }} {{ ing.file_count === 1 ? 'file' : 'files' }}</span>
                                <span v-if="ing.entries_count > 0">
                                    {{ ing.entries_count }} {{ ing.entries_count === 1 ? 'entry' : 'entries' }} detected
                                </span>
                                <span v-if="ing.created_at">{{ formatNzDate(ing.created_at) }}</span>
                            </div>

                            <p
                                v-if="ing.error_message && ing.status === 'failed'"
                                class="line-clamp-2 text-xs text-destructive"
                            >
                                {{ ing.error_message }}
                            </p>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <Link
                                v-if="ing.status === 'committed' && ing.committed_service_event_id"
                                :href="serviceEventsShow.url(ing.committed_service_event_id)"
                            >
                                <Button variant="outline" size="sm">
                                    <ExternalLink class="size-3.5" />
                                    View Entry
                                </Button>
                            </Link>

                            <Link :href="ingestionsShow.url(ing.id)">
                                <Button
                                    :variant="ing.status === 'ready_for_review' ? 'default' : 'outline'"
                                    size="sm"
                                    :class="
                                        ing.status === 'ready_for_review'
                                            ? 'bg-emerald-600 text-white hover:bg-emerald-700'
                                            : ''
                                    "
                                >
                                    {{ ing.status === 'committed' ? 'Inspect' : 'Review' }}
                                    <ArrowRight class="size-3.5" />
                                </Button>
                            </Link>

                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                @click="discardTarget = ing"
                            >
                                <Trash2 class="size-3.5" />
                                Discard
                            </Button>
                        </div>
                    </div>
                </div>
            </Card>
        </div>

        <!-- Discard Confirmation Dialog -->
        <Dialog
            v-model:open="discardDialogOpen"
            title="Discard Scan Draft"
            description="This will remove the uploaded scan draft and temporary source files. Already committed service entries are not affected."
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
