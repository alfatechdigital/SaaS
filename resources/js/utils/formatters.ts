/**
 * Display formatting shared by the UI.
 *
 * Two rules from ADR-18 / TBU §5.6:
 * 1. Status badges are **classes only** — the visible label comes from the
 *    server payload (`*Label`, produced by the PHP enum), so a wording exists
 *    in exactly one place.
 * 2. Formatting takes `locale`, `currency` and `timeZone` explicitly: the SSR
 *    renderer and the browser must format with the same values (ADR-19, nomor
 *    lama), so nothing here reads the runtime's own locale.
 */

export function projectStatusClass(status: string): string {
    switch (status) {
        case 'lead':
            return 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300';
        case 'negotiation':
            return 'bg-amber-100 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300';
        case 'deal':
            return 'bg-sky-100 dark:bg-sky-950/80 text-sky-800 dark:text-sky-300';
        case 'development':
            return 'bg-blue-100 dark:bg-blue-950/80 text-blue-800 dark:text-blue-300';
        case 'review':
            return 'bg-indigo-100 dark:bg-indigo-950/80 text-indigo-800 dark:text-indigo-300';
        case 'completed':
            return 'bg-emerald-100 dark:bg-emerald-950/80 text-emerald-800 dark:text-emerald-300';
        case 'cancelled':
            return 'bg-rose-100 dark:bg-rose-950/80 text-rose-800 dark:text-rose-300';
        default:
            return 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300';
    }
}

export function contentStatusClass(status: string): string {
    switch (status) {
        case 'idea':
            return 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300';
        case 'draft':
            return 'bg-amber-100 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300';
        case 'review':
            return 'bg-indigo-100 dark:bg-indigo-950/80 text-indigo-800 dark:text-indigo-300';
        case 'approved':
            return 'bg-blue-100 dark:bg-blue-950/80 text-blue-800 dark:text-blue-300';
        case 'scheduled':
            return 'bg-purple-100 dark:bg-purple-950/80 text-purple-800 dark:text-purple-300';
        case 'published':
            return 'bg-emerald-100 dark:bg-emerald-950/80 text-emerald-800 dark:text-emerald-300';
        default:
            return 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300';
    }
}

export function customerInvoiceStatusClass(status: string): string {
    switch (status) {
        case 'draft':
            return 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700';
        case 'open':
            return 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-900';
        case 'paid':
            return 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900';
        case 'void':
            return 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-900';
        case 'refunded':
            return 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700';
        default:
            return 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700';
    }
}

export function leadStatusClass(status: string): string {
    switch (status) {
        case 'new':
            return 'bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-900';
        case 'contacted':
            return 'bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-900';
        case 'follow_up':
            return 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-900';
        case 'meeting':
            return 'bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-900';
        case 'proposal':
            return 'bg-cyan-50 dark:bg-cyan-950/60 text-cyan-700 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-900';
        case 'negotiation':
            return 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-900';
        case 'won':
            return 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900';
        case 'lost':
            return 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-900';
        default:
            return 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700';
    }
}

/**
 * Tailwind classes for the activity log timeline badge. `null` means the stored
 * action sentence could not be classified.
 */
export function activityActionClass(actionType: string | null): string {
    switch (actionType) {
        case 'created':
            return 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300';
        case 'updated':
            return 'bg-blue-100 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300';
        case 'deleted':
            return 'bg-rose-100 dark:bg-rose-950/60 text-rose-800 dark:text-rose-300';
        default:
            return 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300';
    }
}

export function formatMoney(
    amount: number,
    locale: string,
    currency: string,
): string {
    return new Intl.NumberFormat(locale, {
        style: 'currency',
        currency,
        maximumFractionDigits: currency === 'IDR' ? 0 : 2,
    }).format(amount);
}

export function formatMoneyShort(
    amount: number,
    locale: string,
    currency: string,
): string {
    return new Intl.NumberFormat(locale, {
        style: 'currency',
        currency,
        notation: 'compact',
        maximumFractionDigits: 1,
    }).format(amount);
}

export function formatDate(
    iso: string | null,
    locale: string,
    timeZone: string,
): string {
    if (!iso) {
        return '-';
    }

    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '-';
    }

    return new Intl.DateTimeFormat(locale, {
        dateStyle: 'medium',
        timeZone,
    }).format(date);
}

export function formatDateTime(
    iso: string | null,
    locale: string,
    timeZone: string,
): string {
    if (!iso) {
        return '-';
    }

    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '-';
    }

    return new Intl.DateTimeFormat(locale, {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone,
    }).format(date);
}

/**
 * Relative time such as "3 hours ago".
 *
 * Depends on the current clock, so it must NOT be rendered during SSR — pair it
 * with a `mounted` flag and use `formatDateTime()` for the server render.
 */
export function formatRelativeTime(iso: string | null, locale: string): string {
    if (!iso) {
        return '-';
    }

    const then = new Date(iso).getTime();

    if (Number.isNaN(then)) {
        return '-';
    }

    const formatter = new Intl.RelativeTimeFormat(locale, { numeric: 'auto' });
    const seconds = Math.floor((Date.now() - then) / 1000);

    if (seconds < 60) {
        return formatter.format(0, 'second');
    }

    const minutes = Math.floor(seconds / 60);

    if (minutes < 60) {
        return formatter.format(-minutes, 'minute');
    }

    const hours = Math.floor(minutes / 60);

    if (hours < 24) {
        return formatter.format(-hours, 'hour');
    }

    const days = Math.floor(hours / 24);

    if (days < 30) {
        return formatter.format(-days, 'day');
    }

    const months = Math.floor(days / 30);

    if (months < 12) {
        return formatter.format(-months, 'month');
    }

    return formatter.format(-Math.floor(months / 12), 'year');
}

/**
 * @deprecated Indonesian-only helpers, replaced by the locale-aware functions
 * above. Removed at the end of Tahap D once every page uses `useFormat()`.
 */
export function formatRupiah(amount: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
}

/** @deprecated see `formatRupiah`. */
export function formatRupiahShort(amount: number): string {
    if (amount >= 1_000_000_000) {
        return (amount / 1_000_000_000).toFixed(1).replace(/\.0$/, '') + ' M';
    }
    if (amount >= 1_000_000) {
        return (amount / 1_000_000).toFixed(1).replace(/\.0$/, '') + ' Jt';
    }
    if (amount >= 1_000) {
        return (amount / 1_000).toFixed(1).replace(/\.0$/, '') + ' Rb';
    }
    return amount.toString();
}

/**
 * @deprecated Uppercase names in Indonesian, pinned to Jakarta. Use
 * `formatDate(iso, locale, timeZone)` instead.
 */
export function formatDateId(iso: string | null): string {
    return formatDate(iso, 'id-ID', 'Asia/Jakarta');
}

/** @deprecated see `formatDateId`. */
export function formatDateTimeId(iso: string | null): string {
    return formatDateTime(iso, 'id-ID', 'Asia/Jakarta');
}

/** @deprecated see `formatDateId`. */
export function formatTimeAgo(iso: string | null): string {
    return formatRelativeTime(iso, 'id');
}
