<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import type {
    PublicInvoice,
    PublicInvoiceTenant,
    PublicInvoiceUrls,
} from '@/types';
import { customerInvoiceStatusClass } from '@/utils/formatters';
import { useFormat } from '@/composables/useFormat';
import { useTranslations } from '@/composables/useTranslations';

/**
 * Public payment status page (B-5 Lite, tugas 10 Des).
 *
 * The status comes from our database, updated only by the verified Midtrans
 * webhook (tugas 09 Des). While the invoice is still open it re-requests the
 * `invoice` prop periodically so a customer returning from Snap sees the change
 * without reloading the whole page.
 */
const props = defineProps<{
    invoice: PublicInvoice;
    tenant: PublicInvoiceTenant;
    urls: PublicInvoiceUrls;
}>();

const { t } = useTranslations();
const { money, date: formatDate } = useFormat();
const paying = ref(false);
const refreshing = ref(false);
let poll: ReturnType<typeof setInterval> | null = null;

function refresh(): void {
    refreshing.value = true;

    router.reload({
        only: ['invoice'],
        onFinish: () => {
            refreshing.value = false;
        },
    });
}

function pay(): void {
    paying.value = true;

    router.post(
        props.urls.pay,
        {},
        {
            onFinish: () => {
                paying.value = false;
            },
        },
    );
}

onMounted(() => {
    if (props.invoice.status === 'open') {
        poll = setInterval(refresh, 5000);
    }
});

onUnmounted(() => {
    if (poll !== null) {
        clearInterval(poll);
    }
});
</script>

<template>
    <Head :title="`${t('Payment status')} ${invoice.number} - ${tenant.name}`">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <div
        class="flex min-h-screen items-start justify-center bg-slate-50 px-4 py-8 sm:items-center sm:py-12 dark:bg-slate-950"
    >
        <main class="w-full max-w-2xl space-y-4">
            <div
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <div
                    class="flex flex-col gap-4 border-b border-slate-100 p-6 sm:flex-row sm:items-start sm:justify-between dark:border-slate-800"
                >
                    <div>
                        <p
                            class="text-xs font-bold tracking-widest text-slate-400 uppercase"
                        >
                            {{ t('Payment status') }}
                        </p>
                        <h1
                            class="mt-1 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl dark:text-slate-100"
                        >
                            {{ invoice.number }}
                        </h1>
                        <p
                            class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                        >
                            {{ money(invoice.amount) }} ·
                            {{ tenant.name }}
                        </p>
                    </div>
                    <span
                        :class="[
                            'inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-bold',
                            customerInvoiceStatusClass(invoice.status),
                        ]"
                    >
                        {{ invoice.statusLabel }}
                    </span>
                </div>

                <div class="space-y-6 p-6">
                    <ol class="space-y-4">
                        <li class="flex gap-3">
                            <span
                                class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300"
                            >
                                <span
                                    class="material-symbols-outlined text-[18px]"
                                    >description</span
                                >
                            </span>
                            <div>
                                <p
                                    class="text-sm font-bold text-slate-900 dark:text-slate-100"
                                >
                                    {{ t('Invoice issued') }}
                                </p>
                                <p
                                    class="text-xs text-slate-500 dark:text-slate-400"
                                >
                                    {{
                                        invoice.issuedAt
                                            ? formatDate(invoice.issuedAt)
                                            : t('Not issued yet')
                                    }}
                                    ·
                                    {{
                                        t('due on :date', {
                                            date: formatDate(invoice.dueAt),
                                        })
                                    }}
                                </p>
                            </div>
                        </li>

                        <li class="flex gap-3">
                            <span
                                :class="[
                                    'mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full',
                                    invoice.status === 'paid'
                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                        : invoice.status === 'refunded'
                                          ? 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'
                                          : invoice.status === 'void'
                                            ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'
                                            : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
                                ]"
                            >
                                <span
                                    class="material-symbols-outlined text-[18px]"
                                    >{{
                                        invoice.status === 'paid'
                                            ? 'task_alt'
                                            : invoice.status === 'refunded'
                                              ? 'undo'
                                              : invoice.status === 'void'
                                                ? 'cancel'
                                                : 'schedule'
                                    }}</span
                                >
                            </span>
                            <div>
                                <p
                                    class="text-sm font-bold text-slate-900 dark:text-slate-100"
                                >
                                    {{
                                        invoice.status === 'paid'
                                            ? t('Payment received')
                                            : invoice.status === 'refunded'
                                              ? t('Refunded')
                                              : invoice.status === 'void'
                                                ? t('Invoice cancelled')
                                                : t('Awaiting payment')
                                    }}
                                </p>
                                <p
                                    class="text-xs text-slate-500 dark:text-slate-400"
                                >
                                    {{
                                        invoice.status === 'paid'
                                            ? formatDate(invoice.paidAt)
                                            : invoice.status === 'refunded'
                                              ? invoice.refundedAt
                                                  ? t('Refunded on :date', {
                                                        date: formatDate(
                                                            invoice.refundedAt,
                                                        ),
                                                    })
                                                  : t(
                                                        'This invoice was refunded.',
                                                    )
                                              : invoice.status === 'void'
                                                ? t(
                                                      'The transaction expired or was cancelled.',
                                                  )
                                                : invoice.isOverdue
                                                  ? t(
                                                        'The due date has passed.',
                                                    )
                                                  : t(
                                                        'The status updates automatically once the payment is confirmed.',
                                                    )
                                    }}
                                </p>
                            </div>
                        </li>
                    </ol>

                    <div class="space-y-2">
                        <button
                            v-if="invoice.canPay"
                            type="button"
                            :disabled="paying"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition-colors hover:bg-blue-700 disabled:opacity-60"
                            @click="pay"
                        >
                            <span class="material-symbols-outlined text-[20px]"
                                >payments</span
                            >
                            {{
                                paying
                                    ? t('Opening the payment page...')
                                    : invoice.hasPaymentLink
                                      ? t('Continue payment')
                                      : t('Pay now')
                            }}
                        </button>

                        <a
                            v-if="invoice.status === 'paid'"
                            :href="urls.receipt"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition-colors hover:bg-emerald-700"
                        >
                            <span class="material-symbols-outlined text-[20px]"
                                >receipt_long</span
                            >
                            {{ t('View receipt') }}
                        </a>

                        <button
                            type="button"
                            :disabled="refreshing"
                            class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 disabled:opacity-60 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            @click="refresh"
                        >
                            <span class="material-symbols-outlined text-[18px]"
                                >refresh</span
                            >
                            {{
                                refreshing
                                    ? t('Refreshing...')
                                    : t('Refresh status')
                            }}
                        </button>
                    </div>
                </div>
            </div>

            <div
                class="flex items-center justify-between px-2 text-xs text-slate-500 dark:text-slate-400"
            >
                <a
                    :href="urls.show"
                    class="font-semibold text-blue-600 hover:underline dark:text-blue-400"
                >
                    ← {{ t('Back to invoice') }}
                </a>
                <span>{{ tenant.name }}</span>
            </div>
        </main>
    </div>
</template>
