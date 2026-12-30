import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function formatNzd(value: number | string | null | undefined): string {
    if (value === null || value === undefined || value === '') {
        return '$0.00';
    }
    const num = typeof value === 'string' ? Number.parseFloat(value) : value;
    if (Number.isNaN(num)) {
        return '$0.00';
    }
    return new Intl.NumberFormat('en-NZ', {
        style: 'currency',
        currency: 'NZD',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(num);
}

export function formatKm(value: number | string | null | undefined): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }
    const num = typeof value === 'string' ? Number.parseFloat(value) : value;
    if (Number.isNaN(num)) {
        return '—';
    }
    return `${new Intl.NumberFormat('en-NZ', { maximumFractionDigits: 0 }).format(num)} km`;
}

export function formatNzDate(value: string | null | undefined): string {
    if (!value) return '—';
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value);
    if (match) {
        return `${match[3]}/${match[2]}/${match[1]}`;
    }
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return value;
    return new Intl.DateTimeFormat('en-NZ', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(d);
}
