<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import Select from '@/components/ui/Select.vue';
import Textarea from '@/components/ui/Textarea.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { FUEL_TYPES } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Camera, Car, Save, ShieldCheck, Wrench } from '@lucide/vue';
import { photo as vehiclesPhoto, show as vehiclesShow, update as vehiclesUpdate } from '@routes/vehicles';
import { ref } from 'vue';

interface VehicleSpecs {
    oil_grade?: string | null;
    oil_capacity?: string | null;
    tyre_size?: string | null;
    tyre_pressure?: string | null;
    wiper_size?: string | null;
    battery?: string | null;
}

interface EditableVehicle {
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
    notes: string | null;
    has_photo: boolean;
}

const props = defineProps<{
    vehicle: EditableVehicle;
}>();

const photoPreview = ref<string | null>(props.vehicle.has_photo ? vehiclesPhoto.url(props.vehicle.id) : null);

const form = useForm({
    plate: props.vehicle.plate ?? '',
    nickname: props.vehicle.nickname ?? '',
    make: props.vehicle.make ?? '',
    model: props.vehicle.model ?? '',
    submodel: props.vehicle.submodel ?? '',
    year: props.vehicle.year !== null ? String(props.vehicle.year) : '',
    colour: props.vehicle.colour ?? '',
    vin: props.vehicle.vin ?? '',
    chassis: props.vehicle.chassis ?? '',
    fuel_type: props.vehicle.fuel_type ?? 'petrol',
    engine_cc: props.vehicle.engine_cc !== null ? String(props.vehicle.engine_cc) : '',
    transmission: props.vehicle.transmission ?? '',
    body_style: props.vehicle.body_style ?? '',
    first_registered_nz_at: props.vehicle.first_registered_nz_at ?? '',
    purchased_at: props.vehicle.purchased_at ?? '',
    sold_at: props.vehicle.sold_at ?? '',
    is_active: Boolean(props.vehicle.is_active),
    wof_expires_at: props.vehicle.wof_expires_at ?? '',
    rego_expires_at: props.vehicle.rego_expires_at ?? '',
    ruc_enabled: Boolean(props.vehicle.ruc_enabled),
    ruc_paid_to_km: props.vehicle.ruc_paid_to_km !== null ? String(props.vehicle.ruc_paid_to_km) : '',
    ruc_licence_number: props.vehicle.ruc_licence_number ?? '',
    specs_json: {
        oil_grade: props.vehicle.specs_json?.oil_grade ?? '',
        oil_capacity: props.vehicle.specs_json?.oil_capacity ?? '',
        tyre_size: props.vehicle.specs_json?.tyre_size ?? '',
        tyre_pressure: props.vehicle.specs_json?.tyre_pressure ?? '',
        wiper_size: props.vehicle.specs_json?.wiper_size ?? '',
        battery: props.vehicle.specs_json?.battery ?? '',
    },
    notes: props.vehicle.notes ?? '',
    photo: null as File | null,
});

function handlePhotoChange(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    form.photo = file;
    if (file) {
        photoPreview.value = URL.createObjectURL(file);
    }
}

function handleFuelChange(val: string) {
    form.fuel_type = val;
    if (['diesel', 'ev', 'phev'].includes(val)) {
        form.ruc_enabled = true;
    }
}

function submit() {
    if (form.photo) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(vehiclesUpdate.url(props.vehicle.id), {
            forceFormData: true,
        });
    } else {
        form.transform((data) => {
            const { photo: _unusedPhoto, ...rest } = data;
            return rest;
        }).put(vehiclesUpdate.url(props.vehicle.id));
    }
}
</script>

<template>
    <Head :title="`Edit ${vehicle.display_name}`" />
    <AppLayout :title="`Edit ${vehicle.display_name}`">
        <div class="space-y-5">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <Link
                        :href="vehiclesShow.url(vehicle.id)"
                        class="mb-1 inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft class="size-3.5" />
                        Back to {{ vehicle.display_name }}
                    </Link>
                    <h1 class="text-2xl font-bold tracking-tight">Edit Vehicle</h1>
                </div>
            </div>

            <form class="space-y-5" @submit.prevent="submit">
                <!-- Photo & Ownership Status -->
                <Card class="p-5">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                        <div class="relative aspect-[16/10] w-full overflow-hidden rounded-lg border border-border bg-muted sm:w-56 sm:shrink-0">
                            <img
                                v-if="photoPreview"
                                :src="photoPreview"
                                :alt="vehicle.display_name"
                                class="h-full w-full object-cover"
                            />
                            <div v-else class="flex h-full w-full items-center justify-center text-muted-foreground/50">
                                <Car class="size-10" />
                            </div>
                        </div>

                        <div class="min-w-0 flex-1 space-y-4">
                            <div>
                                <Label for="photo" class="mb-1.5 block">Vehicle Photo</Label>
                                <label
                                    for="photo"
                                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-md border border-input bg-background px-3.5 py-2 text-sm font-medium shadow-xs hover:bg-accent"
                                >
                                    <Camera class="size-4" />
                                    <span>{{ form.photo ? form.photo.name : 'Upload / Replace Photo' }}</span>
                                </label>
                                <input
                                    id="photo"
                                    type="file"
                                    accept="image/*"
                                    class="sr-only"
                                    @change="handlePhotoChange"
                                />
                                <p class="mt-1 text-xs text-muted-foreground">JPG, PNG, or WebP up to 12 MB.</p>
                                <p v-if="form.errors.photo" class="mt-1 text-xs text-destructive">{{ form.errors.photo }}</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-4 border-t border-border pt-3">
                                <label class="inline-flex min-h-10 cursor-pointer items-center gap-2.5 text-sm font-medium">
                                    <input
                                        v-model="form.is_active"
                                        type="checkbox"
                                        class="size-4 rounded border-input accent-emerald-600"
                                    />
                                    Active vehicle in garage
                                </label>
                                <div v-if="!form.is_active" class="w-full sm:w-48">
                                    <Label for="sold_at" class="mb-1 block text-xs">Sold / Archived Date</Label>
                                    <Input id="sold_at" v-model="form.sold_at" type="date" />
                                    <p v-if="form.errors.sold_at" class="mt-1 text-xs text-destructive">{{ form.errors.sold_at }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </Card>

                <!-- Core Identity -->
                <Card class="p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <Car class="size-4 text-emerald-600 dark:text-emerald-400" />
                        <h2 class="text-base font-semibold">Vehicle Identity & Specs</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="space-y-1.5">
                            <Label for="plate">NZ Number Plate *</Label>
                            <Input id="plate" v-model="form.plate" required class="font-mono uppercase" placeholder="ABC123" />
                            <p v-if="form.errors.plate" class="text-xs text-destructive">{{ form.errors.plate }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="nickname">Nickname (optional)</Label>
                            <Input id="nickname" v-model="form.nickname" placeholder="e.g. Family Wagon" />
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
                            <Input id="model" v-model="form.model" required placeholder="Hilux" />
                            <p v-if="form.errors.model" class="text-xs text-destructive">{{ form.errors.model }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="submodel">Submodel / Trim</Label>
                            <Input id="submodel" v-model="form.submodel" placeholder="SR5 4WD" />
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
                            <Label for="engine_cc">Engine Capacity (cc)</Label>
                            <Input id="engine_cc" v-model="form.engine_cc" type="number" min="50" max="20000" placeholder="2755" />
                            <p v-if="form.errors.engine_cc" class="text-xs text-destructive">{{ form.errors.engine_cc }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="transmission">Transmission</Label>
                            <Input id="transmission" v-model="form.transmission" placeholder="6-Speed Automatic" />
                            <p v-if="form.errors.transmission" class="text-xs text-destructive">{{ form.errors.transmission }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="colour">Colour</Label>
                            <Input id="colour" v-model="form.colour" placeholder="Silver" />
                            <p v-if="form.errors.colour" class="text-xs text-destructive">{{ form.errors.colour }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="body_style">Body Style</Label>
                            <Input id="body_style" v-model="form.body_style" placeholder="Utility / SUV / Hatchback" />
                            <p v-if="form.errors.body_style" class="text-xs text-destructive">{{ form.errors.body_style }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="vin">VIN</Label>
                            <Input id="vin" v-model="form.vin" class="font-mono uppercase" placeholder="17-character VIN" />
                            <p v-if="form.errors.vin" class="text-xs text-destructive">{{ form.errors.vin }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="chassis">Chassis Number</Label>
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

                <!-- NZ Compliance (WOF, Rego, RUC) -->
                <Card class="p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <ShieldCheck class="size-4 text-emerald-600 dark:text-emerald-400" />
                        <h2 class="text-base font-semibold">NZ Compliance (WOF, Rego & RUC)</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
                                <Input
                                    id="ruc_paid_to_km"
                                    v-model="form.ruc_paid_to_km"
                                    type="number"
                                    min="0"
                                    placeholder="150000"
                                />
                                <p v-if="form.errors.ruc_paid_to_km" class="text-xs text-destructive">{{ form.errors.ruc_paid_to_km }}</p>
                            </div>

                            <div class="space-y-1.5">
                                <Label for="ruc_licence_number">RUC Licence Number</Label>
                                <Input
                                    id="ruc_licence_number"
                                    v-model="form.ruc_licence_number"
                                    class="font-mono uppercase"
                                    placeholder="Optional RUC label no."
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
                        <h2 class="text-base font-semibold">Glovebox Quick-Specs</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="space-y-1.5">
                            <Label for="spec_oil_grade">Engine Oil Grade</Label>
                            <Input id="spec_oil_grade" v-model="form.specs_json.oil_grade" placeholder="e.g. 5W-30 Full Synthetic" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="spec_oil_capacity">Sump Oil Capacity</Label>
                            <Input id="spec_oil_capacity" v-model="form.specs_json.oil_capacity" placeholder="e.g. 4.2 L" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="spec_tyre_size">Tyre Size</Label>
                            <Input id="spec_tyre_size" v-model="form.specs_json.tyre_size" placeholder="e.g. 205/55R16" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="spec_tyre_pressure">Tyre Pressure</Label>
                            <Input id="spec_tyre_pressure" v-model="form.specs_json.tyre_pressure" placeholder="e.g. 34 PSI" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="spec_wiper_size">Wiper Blade Sizes</Label>
                            <Input id="spec_wiper_size" v-model="form.specs_json.wiper_size" placeholder="e.g. 24&quot; / 16&quot; / 12&quot; rear" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="spec_battery">Battery Spec</Label>
                            <Input id="spec_battery" v-model="form.specs_json.battery" placeholder="e.g. NS60L / DIN55" />
                        </div>
                    </div>
                </Card>

                <!-- Notes -->
                <Card class="p-5">
                    <div class="space-y-1.5">
                        <Label for="notes">Vehicle Notes</Label>
                        <Textarea
                            id="notes"
                            v-model="form.notes"
                            rows="3"
                            placeholder="Paint code, radio PIN, towbar rating, or general ownership notes..."
                        />
                        <p v-if="form.errors.notes" class="text-xs text-destructive">{{ form.errors.notes }}</p>
                    </div>
                </Card>

                <!-- Actions -->
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <Link :href="vehiclesShow.url(vehicle.id)" class="w-full sm:w-auto">
                        <Button type="button" variant="outline" class="w-full">Cancel</Button>
                    </Link>
                    <Button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full bg-emerald-600 text-white hover:bg-emerald-700 sm:w-auto"
                    >
                        <Save class="size-4" />
                        {{ form.processing ? 'Saving...' : 'Save Vehicle Changes' }}
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
