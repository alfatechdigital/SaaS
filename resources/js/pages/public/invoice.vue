<script setup lang="ts">
import { ref } from 'vue';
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
 * Public payment page for a tenant's customer invoice (B-5 Lite, tugas 10 Des).
 *
 * Reached through an opaque token, without login. It only renders the public
 * invoice projection (no internal notes, ids, or provider tokens); paying opens
 * the same Midtrans Snap link as the tenant dashboard, reused on repeated clicks.
 */
const props = defineProps<{
    invoice: PublicInvoice;
    tenant: PublicInvoiceTenant;
    urls: PublicInvoiceUrls;
}>();

const { t } = useTranslations();
const { money, date: formatDate } = useFormat();
const paying = ref(false);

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
</script>

<template>
    <Head :title="`${t('Invoice')} ${invoice.number} - ${tenant.name}`">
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
                            {{ t('Invoice') }}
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
                        :class="[
                            'inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-bold',
                            customerInvoiceStatusClass(invoice.status),
                        ]"
                    >
                        {{ invoice.statusLabel }}
                    </span>
                </div>

                <div class="space-y-6 p-6">
                    <div
                        class="rounded-xl bg-slate-50 p-4 dark:bg-slate-800/60"
                    >
                        <p
                            class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                        >
                            {{ t('Amount due') }}
                        </p>
                        <p
                            class="mt-1 text-3xl font-black text-slate-900 dark:text-slate-100"
                        >
                            {{ money(invoice.amount) }}
                        </p>
                        <p
                            v-if="invoice.isOverdue"
                            class="mt-2 text-xs font-bold text-rose-600 dark:text-rose-400"
                        >
                            {{ t('Overdue') }}
                        </p>
                        <p
                            v-else-if="invoice.status === 'open'"
                            class="mt-2 text-xs font-medium text-slate-500 dark:text-slate-400"
                        >
                            {{
                                t('Due on :date', {
                                    date: formatDate(invoice.dueAt),
                                })
                            }}
                        </p>
                        <p
                            v-else-if="invoice.status === 'paid'"
                            class="mt-2 text-xs font-bold text-emerald-700 dark:text-emerald-400"
                        >
                            {{
                                t('Paid on :date', {
                                    date: formatDate(invoice.paidAt),
                                })
                            }}
                        </p>
                        <p
                            v-else
                            class="mt-2 text-xs font-medium text-slate-500 dark:text-slate-400"
                        >
                            {{
                                invoice.status === 'refunded'
                                    ? t('This invoice was refunded.')
                                    : t('This invoice was cancelled.')
                            }}
                        </p>
                    </div>

                    <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                            >
                                {{ t('Billed to') }}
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
                        <div>
                            <dt
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                            >
                                {{ t('Due date') }}
                            </dt>
                            <dd
                                :class="[
                                    'mt-0.5 font-medium',
                                    invoice.isOverdue
                                        ? 'text-rose-600 dark:text-rose-400'
                                        : 'text-slate-800 dark:text-slate-200',
                                ]"
                            >
                                {{ formatDate(invoice.dueAt) }}
                            </dd>
                        </div>
                        <div v-if="invoice.status === 'paid'">
                            <dt
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                            >
                                {{ t('Payment date') }}
                            </dt>
                            <dd
                                class="mt-0.5 font-medium text-emerald-700 dark:text-emerald-400"
                            >
                                {{ formatDate(invoice.paidAt) }}
                            </dd>
                        </div>
                        <div
                            v-if="
                                invoice.status === 'refunded' &&
                                invoice.refundedAt
                            "
                        >
                            <dt
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                            >
                                {{ t('Refund date') }}
                            </dt>
                            <dd
                                class="mt-0.5 font-medium text-slate-800 dark:text-slate-200"
                            >
                                {{ formatDate(invoice.refundedAt) }}
                            </dd>
                        </div>
                    </dl>

                    <div>
                        <p
                            class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                        >
                            {{ t('Description') }}
                        </p>
                        <p
                            class="mt-1 text-sm whitespace-pre-line text-slate-800 dark:text-slate-200"
                        >
                            {{ invoice.description }}
                        </p>
                    </div>

                    <div class="space-y-3">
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

                        <p
                            v-if="invoice.status === 'open' && !invoice.canPay"
                            class="rounded-xl bg-amber-50 px-4 py-3 text-center text-xs font-medium text-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
                        >
                            {{
                                t(
                                    'Online payment is not available yet. Contact the issuer for payment instructions.',
                                )
                            }}
                        </p>

                        <p
                            v-if="invoice.canPay"
                            class="text-center text-[11px] text-slate-400 dark:text-slate-500"
                        >
                            {{
                                t(
                                    'Payments are processed securely by Midtrans.',
                                )
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="flex flex-col items-center justify-between gap-2 px-2 text-xs text-slate-500 sm:flex-row dark:text-slate-400"
            >
                <div
                    class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1"
                >
                    <span
                        class="font-semibold text-slate-700 dark:text-slate-300"
                    >
                        {{ tenant.name }}
                    </span>
                    <span v-if="tenant.email">{{ tenant.email }}</span>
                    <span v-if="tenant.phone">{{ tenant.phone }}</span>
                    <a
                        v-if="tenant.websiteUrl"
                        :href="tenant.websiteUrl"
                        class="font-semibold text-blue-600 hover:underline dark:text-blue-400"
                    >
                        {{ t('Website') }}
                    </a>
                </div>
                <a
                    :href="urls.status"
                    class="font-semibold text-blue-600 hover:underline dark:text-blue-400"
                >
                    {{ t('Check payment status') }}
                </a>
            </div>
        </main>
    </div>
</template>
