const dateFormatter = new Intl.DateTimeFormat('en-GB', {
    weekday: 'short',
    day: '2-digit',
    month: 'short',
    year: 'numeric',
});

const dayFormatter = new Intl.DateTimeFormat('en-GB', {
    weekday: 'long',
    day: '2-digit',
    month: 'long',
    year: 'numeric',
});

export function formatDate(value?: string | null, long = false): string {
    if (!value) {
        return '—';
    }

    const date = new Date(value.length === 10 ? `${value}T00:00:00` : value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return (long ? dayFormatter : dateFormatter).format(date);
}

export function formatTime(value?: string | null): string {
    if (!value) {
        return '—';
    }

    return value.slice(0, 5);
}

export function todayISO(): string {
    const now = new Date();
    const offset = now.getTimezoneOffset();
    return new Date(now.getTime() - offset * 60_000).toISOString().slice(0, 10);
}

export function initials(name?: string | null): string {
    if (!name) {
        return 'RS';
    }

    return name
        .replace(/^(Dr\.|Prof\.|Ir\.|M\.Kom\.|M\.T\.|S\.Kom\.)\s+/i, '')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

export function relativeExpiry(iso?: string | null): string {
    if (!iso) {
        return '—';
    }

    const diff = new Date(iso).getTime() - Date.now();

    if (diff <= 0) {
        return 'Deadline passed';
    }

    const minutes = Math.floor(diff / 60_000);
    const hours = Math.floor(minutes / 60);
    const days = Math.floor(hours / 24);

    if (days > 0) {
        return `${days}d ${hours % 24}h left`;
    }

    if (hours > 0) {
        return `${hours}h ${minutes % 60}m left`;
    }

    return `${minutes}m left`;
}

export function statusClasses(status?: string | null): string {
    switch (status) {
        case 'empty':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200';
        case 'scheduled':
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200';
        case 'in_use':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200';
        case 'pending':
        case 'pending_confirmation':
            return 'bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-200';
        case 'confirmed':
        case 'scheduled_confirmed':
            return 'bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-200';
        case 'completed':
            return 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200';
        case 'expired':
            return 'bg-orange-50 text-orange-700 ring-1 ring-inset ring-orange-200';
        case 'cancelled':
            return 'bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-200';
        case 'online':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200';
        case 'offline':
            return 'bg-slate-100 text-slate-500 ring-1 ring-inset ring-slate-200';
        default:
            return 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200';
    }
}

export function statusLabel(status?: string | null): string {
    if (!status) {
        return 'Unknown';
    }

    return status
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

export function notificationTone(category?: string | null): string {
    switch (category) {
        case 'success':
            return 'bg-emerald-50 text-emerald-700';
        case 'warning':
            return 'bg-amber-50 text-amber-700';
        case 'danger':
            return 'bg-rose-50 text-rose-700';
        default:
            return 'bg-sky-50 text-sky-700';
    }
}

export function facilityIcon(name: string): string {
    const value = name.toLowerCase();

    if (value.includes('pc') || value.includes('computer')) return 'monitor';
    if (value.includes('projector') || value.includes('screen')) return 'projector';
    if (value.includes('air') || value.includes('ac')) return 'wind';
    if (value.includes('sound') || value.includes('audio')) return 'volume';
    if (value.includes('wifi') || value.includes('wi-fi')) return 'wifi';
    if (value.includes('whiteboard')) return 'pen';
    if (value.includes('stage')) return 'mic';

    return 'sparkles';
}
