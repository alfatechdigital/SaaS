<script setup lang="ts">
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import type {
    PublicInvoice,
    PublicInvoiceTenant,
    PublicInvoiceUrls,
} from '@/types';
import {
    formatDateId,
    formatRupiah,
    getCustomerInvoiceStatusBadge,
} from '@/utils/formatters';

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
    <Head :title="`Invoice ${invoice.number} - ${tenant.name}`">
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
                            Invoice
                        </p>
                        <h1
                            class="mt-1 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl dark:text-slate-100"
                        >
                            {{ invoice.number }}
                        </h1>
                        <p
                            class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                        >
                            Dari {{ tenant.name }}
                        </p>
                    </div>
                    <span
                        :class="[
                            'inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-bold',
                            getCustomerInvoiceStatusBadge(invoice.status).class,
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
                            Total tagihan
                        </p>
                        <p
                            class="mt-1 text-3xl font-black text-slate-900 dark:text-slate-100"
                        >
                            {{ formatRupiah(invoice.amount) }}
                        </p>
                        <p
                            v-if="invoice.isOverdue"
                            class="mt-2 text-xs font-bold text-rose-600 dark:text-rose-400"
                        >
                            Lewat jatuh tempo
                        </p>
                        <p
                            v-else-if="invoice.status === 'open'"
                            class="mt-2 text-xs font-medium text-slate-500 dark:text-slate-400"
                        >
                            Jatuh tempo {{ formatDateId(invoice.dueAt) }}
                        </p>
                        <p
                            v-else-if="invoice.status === 'paid'"
                            class="mt-2 text-xs font-bold text-emerald-700 dark:text-emerald-400"
                        >
                            Lunas pada {{ formatDateId(invoice.paidAt) }}
                        </p>
                        <p
                            v-else
                            class="mt-2 text-xs font-medium text-slate-500 dark:text-slate-400"
                        >
                            {{
                                invoice.status === 'refunded'
                                    ? 'Dana invoice ini telah dikembalikan.'
                                    : 'Invoice ini sudah dibatalkan.'
                            }}
                        </p>
                    </div>

                    <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                            >
                                Ditagihkan kepada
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
                                Tanggal terbit
                            </dt>
                            <dd
                                class="mt-0.5 font-medium text-slate-800 dark:text-slate-200"
                            >
                                {{ formatDateId(invoice.issuedAt) }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                            >
                                Jatuh tempo
                            </dt>
                            <dd
                                :class="[
                                    'mt-0.5 font-medium',
                                    invoice.isOverdue
                                        ? 'text-rose-600 dark:text-rose-400'
                                        : 'text-slate-800 dark:text-slate-200',
                                ]"
                            >
                                {{ formatDateId(invoice.dueAt) }}
                            </dd>
                        </div>
                        <div v-if="invoice.status === 'paid'">
                            <dt
                                class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                            >
                                Tanggal bayar
                            </dt>
                            <dd
                                class="mt-0.5 font-medium text-emerald-700 dark:text-emerald-400"
                            >
                                {{ formatDateId(invoice.paidAt) }}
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
                                Tanggal pengembalian dana
                            </dt>
                            <dd
                                class="mt-0.5 font-medium text-slate-800 dark:text-slate-200"
                            >
                                {{ formatDateId(invoice.refundedAt) }}
                            </dd>
                        </div>
                    </dl>

                    <div>
                        <p
                            class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                        >
                            Keterangan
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
                                    ? 'Membuka halaman pembayaran…'
                                    : invoice.hasPaymentLink
                                      ? 'Lanjutkan Pembayaran'
                                      : 'Bayar Sekarang'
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
                            Lihat Tanda Terima
                        </a>

                        <p
                            v-if="invoice.status === 'open' && !invoice.canPay"
                            class="rounded-xl bg-amber-50 px-4 py-3 text-center text-xs font-medium text-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
                        >
                            Pembayaran online belum tersedia. Hubungi penerbit
                            invoice untuk instruksi pembayaran.
                        </p>

                        <p
                            v-if="invoice.canPay"
                            class="text-center text-[11px] text-slate-400 dark:text-slate-500"
                        >
                            Pembayaran diproses secara aman oleh Midtrans.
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
                        Website
                    </a>
                </div>
                <a
                    :href="urls.status"
                    class="font-semibold text-blue-600 hover:underline dark:text-blue-400"
                >
                    Cek status pembayaran
                </a>
            </div>
        </main>
    </div>
</template>
