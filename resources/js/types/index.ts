export interface AuthUser {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
}

export interface SharedPageProps {
    app: {
        name: string;
        version: string;
        buildSha: string;
        buildDate: string;
        cfAccessEnabled: boolean;
    };
    auth: {
        user: AuthUser | null;
        registrationOpen: boolean;
    };
    flash: {
        success: string | null;
        error: string | null;
        status: string | null;
    };
    [key: string]: unknown;
}

export interface DateCompliance {
    expires_at: string | null;
    days_remaining: number | null;
    status: 'ok' | 'due_soon' | 'overdue' | 'unknown';
}

export interface RucCompliance {
    enabled: boolean;
    paid_to_km: number | null;
    licence_number: string | null;
    remaining_km: number | null;
    estimated_days_remaining: number | null;
    estimated_runout_date: string | null;
    status: 'ok' | 'due_soon' | 'overdue' | 'unknown' | 'not_applicable';
}

export interface NzCompliance {
    wof: DateCompliance;
    rego: DateCompliance;
    ruc: RucCompliance;
}

export interface VehicleSummary {
    id: number;
    plate: string;
    nickname?: string | null;
    display_name: string;
    make: string;
    model: string;
    submodel?: string | null;
    year: number | null;
    colour?: string | null;
    fuel_type: string;
    engine_cc?: number | null;
    is_active: boolean;
    has_photo: boolean;
    latest_km: number | null;
    latest_date?: string | null;
    projected_annual_km: number | null;
    total_spend: number;
    cost_per_km?: number | null;
    service_count: number;
    compliance: NzCompliance;
}

export interface WorkshopItem {
    id: number;
    name: string;
    type: string;
    phone?: string | null;
    email?: string | null;
    address?: string | null;
    website?: string | null;
    notes?: string | null;
    service_events_count?: number;
    total_spend?: number;
}

export interface ServiceItemRecord {
    id?: number;
    item_type: 'part' | 'consumable' | 'labour' | 'fee';
    category?: string | null;
    name: string;
    brand?: string | null;
    part_number?: string | null;
    specification?: string | null;
    quantity: number | string;
    unit?: string | null;
    unit_cost?: number | string | null;
    total_cost?: number | string | null;
    warranty_months?: number | string | null;
    warranty_km?: number | string | null;
}

export interface ServiceAttachmentRecord {
    id: number;
    category: 'invoice' | 'logbook_page' | 'workshop_note' | 'photo' | 'receipt';
    original_filename: string;
    mime_type: string;
    is_image: boolean;
    has_thumbnail: boolean;
    caption?: string | null;
    size_bytes: number;
}

export interface EvaluatedSchedule {
    id: number;
    name: string;
    category: string;
    interval_km: number | null;
    interval_months: number | null;
    last_completed_at: string | null;
    last_completed_km: number | null;
    km_due_at: number | null;
    km_remaining: number | null;
    km_pct: number | null;
    date_due_at: string | null;
    days_remaining: number | null;
    time_pct: number | null;
    estimated_due_date: string | null;
    urgency_pct: number;
    status: 'ok' | 'due_soon' | 'overdue' | 'untracked';
    notes: string | null;
    vehicle_id?: number;
    plate?: string;
    vehicle_name?: string;
}

export const SERVICE_CATEGORIES = [
    { value: 'routine_service', label: 'Routine Service' },
    { value: 'repair', label: 'Repair' },
    { value: 'wof_cof', label: 'WOF / COF Inspection' },
    { value: 'tyres', label: 'Tyres & Alignment' },
    { value: 'brakes', label: 'Brakes' },
    { value: 'battery', label: 'Battery & Electrical' },
    { value: 'diagnostics', label: 'Diagnostics' },
    { value: 'body_glass', label: 'Body & Glass' },
    { value: 'compliance', label: 'Compliance / Rego / RUC' },
    { value: 'other', label: 'Other' },
] as const;

export const FUEL_TYPES = [
    { value: 'petrol', label: 'Petrol' },
    { value: 'diesel', label: 'Diesel (RUC)' },
    { value: 'hybrid', label: 'Hybrid' },
    { value: 'phev', label: 'Plug-in Hybrid / PHEV (RUC)' },
    { value: 'ev', label: 'Electric / EV (RUC)' },
    { value: 'lpg', label: 'LPG' },
    { value: 'other', label: 'Other' },
] as const;

export const WORKSHOP_TYPES = [
    { value: 'garage', label: 'Commercial Garage / Mechanic' },
    { value: 'dealership', label: 'Dealership' },
    { value: 'tyre_shop', label: 'Tyre & Alignment Shop' },
    { value: 'testing_station', label: 'WOF / Testing Station' },
    { value: 'diy', label: 'DIY / Self' },
    { value: 'mobile', label: 'Mobile Mechanic' },
    { value: 'other', label: 'Other' },
] as const;
