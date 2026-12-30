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
import { formatNzd } from '@/lib/utils';
import { WORKSHOP_TYPES, type WorkshopItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Building2,
    ExternalLink,
    Mail,
    MapPin,
    Pencil,
    Phone,
    Plus,
    Search,
    Trash2,
    Wrench,
} from '@lucide/vue';
import { destroy as workshopDestroy, store as workshopStore, update as workshopUpdate } from '@routes/workshops';
import { computed, ref } from 'vue';

const props = defineProps<{
    workshops: WorkshopItem[];
}>();

const searchQuery = ref('');
const typeFilter = ref('all');

const modalOpen = ref(false);
const editingWorkshop = ref<WorkshopItem | null>(null);
const deletingWorkshop = ref<WorkshopItem | null>(null);
const deleteProcessing = ref(false);

const form = useForm({
    name: '',
    type: 'garage',
    phone: '',
    email: '',
    address: '',
    website: '',
    notes: '',
});

const typeLabelMap = new Map<string, string>(WORKSHOP_TYPES.map((t) => [t.value, t.label]));

function getTypeLabel(type: string): string {
    return typeLabelMap.get(type) ?? type;
}

const filteredWorkshops = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.workshops.filter((w) => {
        if (typeFilter.value !== 'all' && w.type !== typeFilter.value) {
            return false;
        }
        if (!q) return true;
        return (
            w.name.toLowerCase().includes(q) ||
            (w.address ?? '').toLowerCase().includes(q) ||
            (w.phone ?? '').toLowerCase().includes(q) ||
            (w.email ?? '').toLowerCase().includes(q) ||
            (w.notes ?? '').toLowerCase().includes(q)
        );
    });
});

const totalServices = computed(() =>
    props.workshops.reduce((sum, w) => sum + (w.service_events_count ?? 0), 0),
);

const totalSpend = computed(() =>
    props.workshops.reduce((sum, w) => sum + (w.total_spend ?? 0), 0),
);

function openCreateModal() {
    editingWorkshop.value = null;
    form.reset();
    form.clearErrors();
    form.type = 'garage';
    modalOpen.value = true;
}

function openEditModal(workshop: WorkshopItem) {
    editingWorkshop.value = workshop;
    form.clearErrors();
    form.name = workshop.name;
    form.type = workshop.type;
    form.phone = workshop.phone ?? '';
    form.email = workshop.email ?? '';
    form.address = workshop.address ?? '';
    form.website = workshop.website ?? '';
    form.notes = workshop.notes ?? '';
    modalOpen.value = true;
}

function submitWorkshop() {
    if (editingWorkshop.value) {
        form.put(workshopUpdate.url(editingWorkshop.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
                editingWorkshop.value = null;
                form.reset();
            },
        });
    } else {
        form.post(workshopStore.url(), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
                form.reset();
            },
        });
    }
}

function confirmDelete(workshop: WorkshopItem) {
    deletingWorkshop.value = workshop;
}

function executeDelete() {
    if (!deletingWorkshop.value) return;
    deleteProcessing.value = true;
    router.delete(workshopDestroy.url(deletingWorkshop.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deleteProcessing.value = false;
            deletingWorkshop.value = null;
        },
    });
}

function safeWebsiteHref(url: string): string {
    if (/^https?:\/\//i.test(url)) return url;
    return `https://${url}`;
}
</script>

<template>
    <Head title="Workshops" />
    <AppLayout title="Workshops">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight">Workshops &amp; Providers</h1>
                <p class="text-sm text-muted-foreground">
                    Track mechanics, dealerships, testing stations, and DIY entries with service spend totals.
                </p>
            </div>
            <Button @click="openCreateModal">
                <Plus class="size-4" />
                Add Workshop
            </Button>
        </div>

        <!-- Summary Strip -->
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <Card class="p-4">
                <p class="text-xs font-medium text-muted-foreground">Saved Workshops</p>
                <p class="mt-1 text-2xl font-semibold">{{ workshops.length }}</p>
            </Card>
            <Card class="p-4">
                <p class="text-xs font-medium text-muted-foreground">Linked Services</p>
                <p class="mt-1 text-2xl font-semibold">{{ totalServices }}</p>
            </Card>
            <Card class="p-4">
                <p class="text-xs font-medium text-muted-foreground">Total Workshop Spend</p>
                <p class="mt-1 text-2xl font-semibold">{{ formatNzd(totalSpend) }}</p>
            </Card>
        </div>

        <!-- Filter Bar -->
        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <div class="relative flex-1 min-w-0">
                <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Search workshops by name, phone, address, or notes..."
                    class="pl-9"
                />
            </div>
            <Select v-model="typeFilter" class="sm:w-56">
                <option value="all">All types</option>
                <option v-for="t in WORKSHOP_TYPES" :key="t.value" :value="t.value">
                    {{ t.label }}
                </option>
            </Select>
        </div>

        <!-- Empty State -->
        <Card v-if="workshops.length === 0" class="flex flex-col items-center justify-center p-10 text-center">
            <Wrench class="mb-3 size-10 text-muted-foreground/60" />
            <h2 class="text-base font-semibold">No workshops saved yet</h2>
            <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                Add your regular mechanic, VTNZ/AA testing station, tyre shop, or a DIY entry to link against service events.
            </p>
            <Button class="mt-4" @click="openCreateModal">
                <Plus class="size-4" />
                Add your first workshop
            </Button>
        </Card>

        <Card v-else-if="filteredWorkshops.length === 0" class="p-8 text-center">
            <p class="text-sm font-medium">No workshops match your filter.</p>
            <p class="mt-1 text-xs text-muted-foreground">Try clearing your search or selecting "All types".</p>
        </Card>

        <!-- Workshops Grid -->
        <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <Card
                v-for="workshop in filteredWorkshops"
                :key="workshop.id"
                class="flex min-w-0 flex-col justify-between gap-4 p-5"
            >
                <div class="space-y-3 min-w-0">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <Building2 class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                <h2 class="truncate text-base font-semibold">{{ workshop.name }}</h2>
                            </div>
                            <Badge variant="secondary">{{ getTypeLabel(workshop.type) }}</Badge>
                        </div>

                        <div class="flex shrink-0 items-center gap-1">
                            <Button
                                size="icon"
                                variant="ghost"
                                aria-label="Edit workshop"
                                @click="openEditModal(workshop)"
                            >
                                <Pencil class="size-4" />
                            </Button>
                            <Button
                                size="icon"
                                variant="ghost"
                                aria-label="Delete workshop"
                                class="text-muted-foreground hover:text-destructive"
                                @click="confirmDelete(workshop)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </div>

                    <div class="space-y-1.5 text-sm text-muted-foreground">
                        <p v-if="workshop.phone" class="flex items-center gap-2">
                            <Phone class="size-3.5 shrink-0" />
                            <a :href="`tel:${workshop.phone}`" class="truncate hover:text-foreground hover:underline">
                                {{ workshop.phone }}
                            </a>
                        </p>
                        <p v-if="workshop.email" class="flex items-center gap-2">
                            <Mail class="size-3.5 shrink-0" />
                            <a :href="`mailto:${workshop.email}`" class="truncate hover:text-foreground hover:underline">
                                {{ workshop.email }}
                            </a>
                        </p>
                        <p v-if="workshop.address" class="flex items-start gap-2">
                            <MapPin class="mt-0.5 size-3.5 shrink-0" />
                            <span class="break-words">{{ workshop.address }}</span>
                        </p>
                        <p v-if="workshop.website" class="flex items-center gap-2">
                            <ExternalLink class="size-3.5 shrink-0" />
                            <a
                                :href="safeWebsiteHref(workshop.website)"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="truncate text-emerald-600 hover:underline dark:text-emerald-400"
                            >
                                {{ workshop.website }}
                            </a>
                        </p>
                    </div>

                    <p
                        v-if="workshop.notes"
                        class="rounded-md bg-muted/60 px-3 py-2 text-xs text-muted-foreground whitespace-pre-line"
                    >
                        {{ workshop.notes }}
                    </p>
                </div>

                <div class="flex items-center justify-between border-t border-border pt-3 text-xs">
                    <span class="text-muted-foreground">
                        <strong class="text-foreground">{{ workshop.service_events_count ?? 0 }}</strong>
                        {{ (workshop.service_events_count ?? 0) === 1 ? 'service' : 'services' }}
                    </span>
                    <span class="font-semibold tabular-nums text-foreground">
                        {{ formatNzd(workshop.total_spend ?? 0) }}
                    </span>
                </div>
            </Card>
        </div>

        <!-- Create / Edit Modal -->
        <Dialog
            :open="modalOpen"
            :title="editingWorkshop ? 'Edit Workshop' : 'Add Workshop'"
            :description="
                editingWorkshop
                    ? 'Update contact details or notes for this service provider.'
                    : 'Save a mechanic, dealership, testing station, or DIY entry.'
            "
            @update:open="modalOpen = $event"
        >
            <form class="space-y-4" @submit.prevent="submitWorkshop">
                <div class="space-y-1.5">
                    <Label for="ws-name">Workshop name</Label>
                    <Input
                        id="ws-name"
                        v-model="form.name"
                        type="text"
                        placeholder="e.g. Smith Motors, VTNZ, DIY Home Garage"
                        required
                    />
                    <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label for="ws-type">Type</Label>
                    <Select id="ws-type" v-model="form.type">
                        <option v-for="t in WORKSHOP_TYPES" :key="t.value" :value="t.value">
                            {{ t.label }}
                        </option>
                    </Select>
                    <p v-if="form.errors.type" class="text-xs text-destructive">{{ form.errors.type }}</p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="ws-phone">Phone</Label>
                        <Input
                            id="ws-phone"
                            v-model="form.phone"
                            type="tel"
                            placeholder="09 555 1234"
                        />
                        <p v-if="form.errors.phone" class="text-xs text-destructive">{{ form.errors.phone }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="ws-email">Email</Label>
                        <Input
                            id="ws-email"
                            v-model="form.email"
                            type="email"
                            placeholder="service@workshop.co.nz"
                        />
                        <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="ws-address">Address</Label>
                    <Input
                        id="ws-address"
                        v-model="form.address"
                        type="text"
                        placeholder="123 Main Road, Auckland"
                    />
                    <p v-if="form.errors.address" class="text-xs text-destructive">{{ form.errors.address }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label for="ws-website">Website</Label>
                    <Input
                        id="ws-website"
                        v-model="form.website"
                        type="text"
                        placeholder="https://workshop.co.nz"
                    />
                    <p v-if="form.errors.website" class="text-xs text-destructive">{{ form.errors.website }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label for="ws-notes">Notes</Label>
                    <Textarea
                        id="ws-notes"
                        v-model="form.notes"
                        placeholder="Preferred mechanic name, opening hours, warranty terms..."
                    />
                    <p v-if="form.errors.notes" class="text-xs text-destructive">{{ form.errors.notes }}</p>
                </div>

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <Button type="button" variant="outline" @click="modalOpen = false">
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Saving...' : editingWorkshop ? 'Save changes' : 'Create workshop' }}
                    </Button>
                </div>
            </form>
        </Dialog>

        <!-- Delete Confirmation Dialog -->
        <Dialog
            :open="deletingWorkshop !== null"
            title="Delete Workshop"
            description="Existing service events linked to this workshop will remain in your logbook without a linked workshop."
            @update:open="(val) => { if (!val) deletingWorkshop = null; }"
        >
            <p v-if="deletingWorkshop" class="text-sm">
                Are you sure you want to delete <strong>{{ deletingWorkshop.name }}</strong>?
            </p>
            <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" @click="deletingWorkshop = null">
                    Cancel
                </Button>
                <Button
                    type="button"
                    variant="destructive"
                    :disabled="deleteProcessing"
                    @click="executeDelete"
                >
                    {{ deleteProcessing ? 'Deleting...' : 'Delete workshop' }}
                </Button>
            </div>
        </Dialog>
    </AppLayout>
</template>
