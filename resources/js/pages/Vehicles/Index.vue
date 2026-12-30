<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatKm, formatNzDate, formatNzd } from '@/lib/utils';
import { FUEL_TYPES, type DateCompliance, type RucCompliance, type VehicleSummary } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Car,
    CheckCircle2,
    Fuel,
    Gauge,
    Plus,
    Search,
    ShieldCheck,
    Wrench,
} from '@lucide/vue';
import { create as vehiclesCreate, photo as vehiclesPhoto, show as vehiclesShow } from '@routes/vehicles';
import { computed, ref } from 'vue';

const props = defineProps<{
    vehicles: VehicleSummary[];
}>();

const search = ref('');
const statusFilter = ref<'active' | 'sold' | 'all'>('active');

const activeCount = computed(() => props.vehicles.filter((v) => v.is_active).length);
const soldCount = computed(() => props.vehicles.filter((v) => !v.is_active).length);

const filteredVehicles = computed(() => {
    const q = search.value.trim().toLowerCase();

    return props.vehicles.filter((v) => {
        if (statusFilter.value === 'active' && !v.is_active) return false;
        if (statusFilter.value === 'sold' && v.is_active) return false;

        if (!q) return true;
        const haystack = [
            v.plate,
            v.display_name,
            v.nickname ?? '',
            v.make,
            v.model,
            v.submodel ?? '',
            v.colour ?? '',
            v.year ? String(v.year) : '',
        ]
            .join(' ')
            .toLowerCase();

        return haystack.includes(q);
    });
});

function fuelLabel(value: string): string {
    return FUEL_TYPES.find((f) => f.value === value)?.label ?? value;
}

function complianceVariant(
    status: DateCompliance['status'] | RucCompliance['status'],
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

function dateComplianceText(label: string, item: DateCompliance): string {
    if (!item.expires_at) return `${label}: Not set`;
    if (item.status === 'overdue' && item.days_remaining !== null) {
        return `${label}: Overdue ${Math.abs(item.days_remaining)}d`;
    }
    if (item.status === 'due_soon' && item.days_remaining !== null) {
        return `${label}: ${item.days_remaining}d left`;
    }
    return `${label}: ${formatNzDate(item.expires_at)}`;
}

function rucComplianceText(ruc: RucCompliance): string {
    if (ruc.remaining_km === null) {
        return ruc.paid_to_km ? `RUC: to ${formatKm(ruc.paid_to_km)}` : 'RUC: Not set';
    }
    if (ruc.remaining_km <= 0) {
        return `RUC: Overdue ${formatKm(Math.abs(ruc.remaining_km))}`;
    }
    return `RUC: ${formatKm(ruc.remaining_km)} left`;
}
</script>

<template>
    <Head title="Garage" />
    <AppLayout title="Garage">
        <div class="space-y-5">
            <!-- Header -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold tracking-tight">Vehicle Garage</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ activeCount }} active {{ activeCount === 1 ? 'vehicle' : 'vehicles' }}
                        <span v-if="soldCount > 0"> • {{ soldCount }} sold / archived</span>
                    </p>
                </div>
                <Link :href="vehiclesCreate.url()" class="shrink-0">
                    <Button class="w-full bg-emerald-600 text-white hover:bg-emerald-700 sm:w-auto">
                        <Plus class="size-4" />
                        Add Vehicle
                    </Button>
                </Link>
            </div>

            <!-- Search & Status Filter Bar -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="relative flex-1 sm:max-w-sm">
                    <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="search"
                        type="search"
                        placeholder="Search plate, make, model, nickname..."
                        class="pl-9"
                    />
                </div>
                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                    <button
                        type="button"
                        :class="[
                            'min-h-10 rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer md:min-h-9',
                            statusFilter === 'active'
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-secondary text-secondary-foreground hover:bg-secondary/80',
                        ]"
                        @click="statusFilter = 'active'"
                    >
                        Active ({{ activeCount }})
                    </button>
                    <button
                        type="button"
                        :class="[
                            'min-h-10 rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer md:min-h-9',
                            statusFilter === 'sold'
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-secondary text-secondary-foreground hover:bg-secondary/80',
                        ]"
                        @click="statusFilter = 'sold'"
                    >
                        Sold / Archived ({{ soldCount }})
                    </button>
                    <button
                        type="button"
                        :class="[
                            'min-h-10 rounded-md px-3 py-1.5 text-xs font-medium transition-colors cursor-pointer md:min-h-9',
                            statusFilter === 'all'
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-secondary text-secondary-foreground hover:bg-secondary/80',
                        ]"
                        @click="statusFilter = 'all'"
                    >
                        All ({{ vehicles.length }})
                    </button>
                </div>
            </div>

            <!-- Empty State: No Vehicles At All -->
            <Card v-if="vehicles.length === 0" class="flex flex-col items-center justify-center p-10 text-center">
                <div class="mb-4 flex size-14 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                    <Car class="size-7" />
                </div>
                <h2 class="text-lg font-semibold">Your garage is empty</h2>
                <p class="mt-1 max-w-md text-sm text-muted-foreground">
                    Add your first vehicle with our free NZ plate lookup wizard to track odometer history, WOF/Rego/RUC compliance, and service invoices.
                </p>
                <Link :href="vehiclesCreate.url()" class="mt-5">
                    <Button class="bg-emerald-600 text-white hover:bg-emerald-700">
                        <Plus class="size-4" />
                        Add Your First Vehicle
                    </Button>
                </Link>
            </Card>

            <!-- Empty State: Filter No Matches -->
            <Card v-else-if="filteredVehicles.length === 0" class="p-8 text-center">
                <p class="text-sm font-medium">No vehicles match your filter.</p>
                <p class="mt-1 text-xs text-muted-foreground">Try clearing the search query or switching between Active and Sold vehicles.</p>
                <div class="mt-4 flex justify-center gap-2">
                    <Button variant="outline" size="sm" @click="search = ''; statusFilter = 'all'">
                        Reset Filters
                    </Button>
                </div>
            </Card>

            <!-- Vehicle Cards Grid -->
            <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                <Link
                    v-for="v in filteredVehicles"
                    :key="v.id"
                    :href="vehiclesShow.url(v.id)"
                    class="group block min-w-0 focus:outline-none"
                >
                    <Card class="flex h-full flex-col overflow-hidden transition-all hover:border-emerald-500/50 hover:shadow-md">
                        <!-- Vehicle Photo / Placeholder -->
                        <div class="relative aspect-[16/9] w-full overflow-hidden bg-muted">
                            <img
                                v-if="v.has_photo"
                                :src="vehiclesPhoto.url(v.id)"
                                :alt="v.display_name"
                                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]"
                                loading="lazy"
                            />
                            <div
                                v-else
                                class="flex h-full w-full items-center justify-center bg-gradient-to-br from-muted to-muted/50 text-muted-foreground/50"
                            >
                                <Car class="size-14" />
                            </div>

                            <!-- NZ Plate Pill -->
                            <div class="absolute left-3 top-3 flex items-center gap-2">
                                <span
                                    class="inline-flex items-center rounded border-2 border-zinc-900 bg-white px-2.5 py-0.5 font-mono text-sm font-bold tracking-widest text-zinc-950 shadow-sm dark:border-zinc-200"
                                >
                                    {{ v.plate }}
                                </span>
                                <Badge v-if="!v.is_active" variant="secondary" class="shadow-xs">
                                    Sold / Archived
                                </Badge>
                            </div>
                        </div>

                        <!-- Card Content -->
                        <div class="flex flex-1 flex-col justify-between gap-4 p-4">
                            <div class="space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <h2 class="truncate text-base font-semibold group-hover:text-emerald-600 dark:group-hover:text-emerald-400">
                                        {{ v.display_name }}
                                    </h2>
                                </div>
                                <p class="truncate text-xs text-muted-foreground">
                                    {{ [v.year, v.make, v.model, v.submodel].filter(Boolean).join(' ') }}
                                </p>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 pt-0.5 text-xs text-muted-foreground">
                                    <span class="inline-flex items-center gap-1">
                                        <Fuel class="size-3.5" />
                                        {{ fuelLabel(v.fuel_type) }}
                                    </span>
                                    <span v-if="v.engine_cc">{{ v.engine_cc.toLocaleString('en-NZ') }} cc</span>
                                    <span v-if="v.colour">{{ v.colour }}</span>
                                </div>
                            </div>

                            <!-- Metrics Strip -->
                            <div class="grid grid-cols-3 gap-2 rounded-lg bg-muted/50 p-2.5">
                                <div class="min-w-0">
                                    <p class="text-[11px] text-muted-foreground">Odometer</p>
                                    <p class="truncate text-xs font-semibold tabular-nums">
                                        {{ formatKm(v.latest_km) }}
                                    </p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] text-muted-foreground">Est. Annual</p>
                                    <p class="truncate text-xs font-semibold tabular-nums">
                                        {{ v.projected_annual_km ? `${v.projected_annual_km.toLocaleString('en-NZ')} km` : '—' }}
                                    </p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] text-muted-foreground">Total Spend</p>
                                    <p class="truncate text-xs font-semibold tabular-nums">
                                        {{ formatNzd(v.total_spend) }}
                                    </p>
                                </div>
                            </div>

                            <!-- Compliance Badges & Service Count -->
                            <div class="space-y-2 border-t border-border pt-3">
                                <div class="flex flex-wrap gap-1.5">
                                    <Badge :variant="complianceVariant(v.compliance.wof.status)" class="gap-1">
                                        <AlertTriangle
                                            v-if="v.compliance.wof.status === 'overdue' || v.compliance.wof.status === 'due_soon'"
                                            class="size-3"
                                        />
                                        <ShieldCheck v-else-if="v.compliance.wof.status === 'ok'" class="size-3" />
                                        {{ dateComplianceText('WOF', v.compliance.wof) }}
                                    </Badge>
                                    <Badge :variant="complianceVariant(v.compliance.rego.status)" class="gap-1">
                                        <AlertTriangle
                                            v-if="v.compliance.rego.status === 'overdue' || v.compliance.rego.status === 'due_soon'"
                                            class="size-3"
                                        />
                                        <CheckCircle2 v-else-if="v.compliance.rego.status === 'ok'" class="size-3" />
                                        {{ dateComplianceText('Rego', v.compliance.rego) }}
                                    </Badge>
                                    <Badge
                                        v-if="v.compliance.ruc.enabled"
                                        :variant="complianceVariant(v.compliance.ruc.status)"
                                        class="gap-1"
                                    >
                                        <Gauge class="size-3" />
                                        {{ rucComplianceText(v.compliance.ruc) }}
                                    </Badge>
                                </div>
                                <div class="flex items-center justify-between text-xs text-muted-foreground">
                                    <span class="inline-flex items-center gap-1">
                                        <Wrench class="size-3.5" />
                                        {{ v.service_count }} {{ v.service_count === 1 ? 'service record' : 'service records' }}
                                    </span>
                                    <span class="font-medium text-emerald-600 group-hover:underline dark:text-emerald-400">
                                        Open Hub →
                                    </span>
                                </div>
                            </div>
                        </div>
                    </Card>
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
