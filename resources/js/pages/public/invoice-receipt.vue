<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type {
    PublicInvoice,
    PublicInvoiceTenant,
    PublicInvoiceUrls,
} from '@/types';
import { useFormat } from '@/composables/useFormat';
import { useTranslations } from '@/composables/useTranslations';

/**
 * Public payment receipt (B-5 Lite, tugas 10 Des).
 *
 * Only reachable for a paid invoice (the controller redirects otherwise). Print
 * styles hide the action bar so the page itself becomes a clean receipt.
 */
defineProps<{
    invoice: PublicInvoice;
    tenant: PublicInvoiceTenant;
    urls: PublicInvoiceUrls;
}>();

const { t } = useTranslations();
const { money, date: formatDate } = useFormat();

function printReceipt(): void {
    window.print();
}
</script>

<template>
    <Head :title="`${t('Receipt')} ${invoice.number} - ${tenant.name}`">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <div
        class="flex min-h-screen items-start justify-center bg-slate-50 px-4 py-8 sm:items-center sm:py-12 dark:bg-slate-950"
    >
        <main class="w-full max-w-2xl space-y-4">
            <div
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 print:border-0 print:shadow-none"
            >
                <div
                    class="flex flex-col gap-4 border-b border-slate-100 p-6 sm:flex-row sm:items-start sm:justify-between dark:border-slate-800"
                >
                    <div>
                        <p
                            class="text-xs font-bold tracking-widest text-emerald-600 uppercase dark:text-emerald-400"
                        >
                            {{ t('Payment receipt') }}
                        </p>
                        <h1
                            class="mt-1 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl dark:text-slate-100"
                        >
                            {{ invoice.number }}
                        </h1>
                        <p
                            class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                        >
                            {{ t('From :tenant', { tenant: tenant.name }) }}
                        </p>
                    </div>
                    <span
                        class="inline-flex w-fit items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300"
                    >
                        <span class="material-symbols-outlined text-[16px]"
                            >task_alt</span
                        >
                        {{ t('Paid') }}
                    </span>
                </div>

                <div class="space-y-6 p-6">
                    <div
                        class="rounded-xl bg-emerald-50 p-4 text-center dark:bg-emerald-950/40"
                    >
                        <p
                            class="text-xs font-semibold text-emerald-700 dark:text-emerald-300"
                        >
                            {{ t('Amount paid') }}
                        </p>
                        <p
                            class="mt-1 text-3xl font-black text-emerald-800 dark:text-emerald-200"
                        >
                            {{ money(invoice.amount) }}
                        </p>
                        <p
                            class="mt-1 text-xs font-medium text-emerald-700 dark:text-emerald-300"
                        >
                            {{
                                t('Paid on :date', {
                                    date: formatDate(invoice.paidAt),
                                })
                            }}
                        </p>
                    </div>

                    <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                            >
                                {{ t('Paid by') }}
                            </dt>
                            <dd
                                class="mt-0.5 font-bold text-slate-900 dark:text-slate-100"
                            >
                                {{ invoice.customerName }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                            >
                                {{ t('Issue date') }}
                            </dt>
                            <dd
                                class="mt-0.5 font-medium text-slate-800 dark:text-slate-200"
                            >
                                {{ formatDate(invoice.issuedAt) }}
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                            >
                                {{ t('Description') }}
                            </dt>
                            <dd
                                class="mt-0.5 font-medium whitespace-pre-line text-slate-800 dark:text-slate-200"
                            >
                                {{ invoice.description }}
                            </dd>
                        </div>
                        <div
                            v-if="invoice.transactionReference"
                            class="sm:col-span-2"
                        >
                            <dt
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                            >
                                {{ t('Transaction reference') }}
                            </dt>
                            <dd
                                class="mt-0.5 font-mono text-xs break-all text-slate-700 dark:text-slate-300"
                            >
                                {{ invoice.transactionReference }}
                            </dd>
                        </div>
                    </dl>

                    <p
                        class="rounded-xl bg-slate-50 p-3 text-xs text-slate-600 dark:bg-slate-800/60 dark:text-slate-300"
                    >
                        {{
                            t(
                                'This invoice has been paid. Keep this page as proof of payment.',
                            )
                        }}
                    </p>

                    <div class="flex flex-wrap gap-2 print:hidden">
                        <button
                            type="button"
                            class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white transition-colors hover:bg-slate-800 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white"
                            @click="printReceipt"
                        >
                            <span class="material-symbols-outlined text-[18px]"
                                >print</span
                            >
                            {{ t('Print / save PDF') }}
                        </button>
                        <a
                            :href="urls.status"
                            class="flex flex-1 items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            {{ t('View status') }}
                        </a>
                    </div>
                </div>
            </div>

            <div
                class="px-2 text-center text-xs text-slate-500 dark:text-slate-400"
            >
                <a
                    :href="urls.show"
                    class="font-semibold text-blue-600 hover:underline dark:text-blue-400"
                >
                    ← {{ t('Back to invoice') }}
                </a>
            </div>
        </main>
    </div>
</template>
