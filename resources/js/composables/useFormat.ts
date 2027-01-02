import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import {
    formatDate,
    formatDateTime,
    formatMoney,
    formatMoneyShort,
    formatRelativeTime,
} from '@/utils/formatters';

/**
 * Locale-aware formatting for a page (TBU D8, §5.6).
 *
 * `locale` is the effective UI language (a user override may differ from the
 * tenant default), while `currency` and `timeZone` come from the tenant's
 * `prefs`. All three originate on the server, so the SSR render and the browser
 * render agree (ADR-19, nomor lama).
 */
export function useFormat() {
    const page = usePage();

    const locale = computed<string>(() => page.props.locale || 'en');
    const currency = computed<string>(
        () => page.props.prefs?.currency ?? 'IDR',
    );
    const timeZone = computed<string>(
        () => page.props.prefs?.timezone ?? 'Asia/Jakarta',
    );

    return {
        locale,
        currency,
        timeZone,
        money: (amount: number): string =>
            formatMoney(amount, locale.value, currency.value),
        moneyShort: (amount: number): string =>
            formatMoneyShort(amount, locale.value, currency.value),
        date: (iso: string | null): string =>
            formatDate(iso, locale.value, timeZone.value),
        dateTime: (iso: string | null): string =>
            formatDateTime(iso, locale.value, timeZone.value),
        timeAgo: (iso: string | null): string =>
            formatRelativeTime(iso, locale.value),
    };
}
