<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import Modal from '@/components/Modal.vue';
import {
    cancel as invoiceVoid,
    destroy as invoiceDestroy,
    issue as invoiceIssue,
    markPaid as invoiceMarkPaid,
    pay as invoicePay,
    refund as invoiceRefund,
    store as invoiceStore,
    update as invoiceUpdate,
} from '@/routes/customer-invoices';
import type { CustomerInvoice, CustomerInvoiceStatus } from '@/types';
import { customerInvoiceStatusClass } from '@/utils/formatters';
import { useFormat } from '@/composables/useFormat';
import { useTranslations } from '@/composables/useTranslations';

/**
 * Invoices the tenant issues to its own customers (B-5 Lite, tugas 07 Des).
 *
 * Drafts can be edited or deleted. Once issued, an invoice is read-only and only
 * moves through explicit status actions; the server enforces the same rules, so
 * the buttons here are convenience, not the safeguard.
 */
const props = defineProps<{
    invoices: CustomerInvoice[];
    paymentEnabled: boolean;
}>();

const page = usePage();
const { t } = useTranslations();
const terms = computed(() => page.props.terms);
const { money, moneyShort, date } = useFormat();
const teamSlug = computed(() => page.props.currentTeam?.slug ?? '');

const statusFilter = ref<'all' | CustomerInvoiceStatus>('all');
const searchQuery = ref('');
const isModalOpen = ref(false);
const editingInvoice = ref<CustomerInvoice | null>(null);
const payingInvoice = ref<number | null>(null);
const refundingInvoice = ref<CustomerInvoice | null>(null);

const refundForm = useForm({
    reason: '',
});

const inputClass =
    'w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-blue-600 focus:outline-none';
const labelClass =
    'block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1';

const statusTabs = computed<
    { value: 'all' | CustomerInvoiceStatus; label: string }[]
>(() => [
    { value: 'all', label: t('All') },
    { value: 'draft', label: t('Draft') },
    { value: 'open', label: t('Unpaid') },
    { value: 'paid', label: t('Paid') },
    { value: 'void', label: t('Cancelled') },
    { value: 'refunded', label: t('Refunded') },
]);

const filteredInvoices = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.invoices.filter((invoice) => {
        if (
            statusFilter.value !== 'all' &&
            invoice.status !== statusFilter.value
        ) {
            return false;
        }

        if (!query) {
            return true;
        }

        return (
            invoice.number.toLowerCase().includes(query) ||
            invoice.customerName.toLowerCase().includes(query) ||
            invoice.description.toLowerCase().includes(query)
        );
    });
});

const summary = computed(() => {
    const outstanding = props.invoices
        .filter((invoice) => invoice.status === 'open')
        .reduce((total, invoice) => total + invoice.amount, 0);

    const paid = props.invoices
        .filter((invoice) => invoice.status === 'paid')
        .reduce((total, invoice) => total + invoice.amount, 0);

    const overdue = props.invoices.filter(
        (invoice) => invoice.isOverdue,
    ).length;

    return {
        outstanding,
        paid,
        overdue,
        total: props.invoices.length,
    };
});

function defaultDueDate(): string {
    return new Date(Date.now() + 14 * 24 * 60 * 60 * 1000)
        .toISOString()
        .split('T')[0];
}

const form = useForm({
    customer_name: '',
    customer_email: '',
    customer_phone: '',
    description: '',
    amount: 0,
    due_at: defaultDueDate(),
    notes: '',
});

function openCreateModal(): void {
    editingInvoice.value = null;
    form.clearErrors();
    form.customer_name = '';
    form.customer_email = '';
    form.customer_phone = '';
    form.description = '';
    form.amount = 0;
    form.due_at = defaultDueDate();
    form.notes = '';
    isModalOpen.value = true;
}

function openEditModal(invoice: CustomerInvoice): void {
    editingInvoice.value = invoice;
    form.clearErrors();
    form.customer_name = invoice.customerName;
    form.customer_email = invoice.customerEmail ?? '';
    form.customer_phone = invoice.customerPhone ?? '';
    form.description = invoice.description;
    form.amount = invoice.amount;
    form.due_at = invoice.dueAt.slice(0, 10);
    form.notes = invoice.notes ?? '';
    isModalOpen.value = true;
}

function saveInvoice(): void {
    if (editingInvoice.value) {
        form.put(
            invoiceUpdate.url({
                current_team: teamSlug.value,
                customerInvoice: editingInvoice.value.id,
            }),
            {
                preserveScroll: true,
                onSuccess: () => {
                    isModalOpen.value = false;
                },
            },
        );

        return;
    }

    form.post(invoiceStore.url({ current_team: teamSlug.value }), {
        preserveScroll: true,
        onSuccess: () => {
            isModalOpen.value = false;
        },
    });
}

function postAction(url: string, confirmation?: string): void {
    if (confirmation && !window.confirm(confirmation)) {
        return;
    }

    router.post(url, {}, { preserveScroll: true });
}

function issueInvoice(invoice: CustomerInvoice): void {
    postAction(
        invoiceIssue.url({
            current_team: teamSlug.value,
            customerInvoice: invoice.id,
        }),
        t('Issue :invoice :number? Once issued it can no longer be edited.', {
            invoice: t(terms.value.invoice ?? 'Invoices').toLowerCase(),
            number: invoice.number,
        }),
    );
}

function markInvoicePaid(invoice: CustomerInvoice): void {
    postAction(
        invoiceMarkPaid.url({
            current_team: teamSlug.value,
            customerInvoice: invoice.id,
        }),
        t('Mark :invoice :number as paid?', {
            invoice: t(terms.value.invoice ?? 'Invoices').toLowerCase(),
            number: invoice.number,
        }),
    );
}

function openRefundModal(invoice: CustomerInvoice): void {
    refundingInvoice.value = invoice;
    refundForm.clearErrors();
    refundForm.reason = '';
}

function submitRefund(): void {
    if (!refundingInvoice.value) {
        return;
    }

    refundForm.post(
        invoiceRefund.url({
            current_team: teamSlug.value,
            customerInvoice: refundingInvoice.value.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                refundingInvoice.value = null;
            },
        },
    );
}

function payInvoice(invoice: CustomerInvoice): void {
    payingInvoice.value = invoice.id;

    router.post(
        invoicePay.url({
            current_team: teamSlug.value,
            customerInvoice: invoice.id,
        }),
        {},
        {
            onFinish: () => {
                payingInvoice.value = null;
            },
        },
    );
}

function voidInvoice(invoice: CustomerInvoice): void {
    postAction(
        invoiceVoid.url({
            current_team: teamSlug.value,
            customerInvoice: invoice.id,
        }),
        t('Cancel :invoice :number?', {
            invoice: t(terms.value.invoice ?? 'Invoices').toLowerCase(),
            number: invoice.number,
        }),
    );
}

function removeInvoice(invoice: CustomerInvoice): void {
    if (
        !window.confirm(
            t('Delete draft :invoice :number?', {
                invoice: t(terms.value.invoice ?? 'Invoices').toLowerCase(),
                number: invoice.number,
            }),
        )
    ) {
        return;
    }

    router.delete(
        invoiceDestroy.url({
            current_team: teamSlug.value,
            customerInvoice: invoice.id,
        }),
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head
        :title="
            t('Customer :invoice', { invoice: t(terms.invoice ?? 'Invoices') })
        "
    />

    <div class="space-y-6 pb-12">
        <!-- Header -->
        <div
            class="flex flex-col gap-4 rounded-2xl border border-slate-100 bg-white p-5 shadow-xs sm:flex-row sm:items-center sm:justify-between sm:p-6 dark:border-slate-800 dark:bg-slate-900"
        >
            <div>
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl dark:text-slate-100"
                >
                    {{
                        t('Customer :invoice', {
                            invoice: t(terms.invoice ?? 'Invoices'),
                        })
                    }}
                </h1>
                <p
                    class="mt-1 text-xs text-slate-500 sm:text-sm dark:text-slate-400"
                >
                    {{
                        t(
                            'Bill your customers, issue the :invoice and record payments.',
                            {
                                invoice: t(
                                    terms.invoice ?? 'Invoices',
                                ).toLowerCase(),
                            },
                        )
                    }}
                </p>
                <span
                    v-if="!paymentEnabled"
                    class="mt-2 inline-flex rounded-full bg-amber-50 px-3 py-1 text-[11px] font-semibold text-amber-700 dark:bg-amber-950/50 dark:text-amber-300"
                >
                    {{ t('Online payments are not active yet') }}
                </span>
            </div>
            <button
                class="flex items-center justify-center gap-1 rounded-xl bg-[#1e40af] px-4 py-2 text-xs font-semibold text-white shadow-sm transition-all hover:bg-blue-700 sm:text-sm"
                @click="openCreateModal"
            >
                <span class="material-symbols-outlined text-[18px]">add</span>
                <span>{{
                    t('New :invoice', {
                        invoice: t(terms.invoice ?? 'Invoices'),
                    })
                }}</span>
            </button>
        </div>

        <!-- KPI cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div
                class="rounded-2xl border border-slate-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <div
                    class="flex items-center justify-between text-xs font-semibold text-slate-500 dark:text-slate-400"
                >
                    <span>{{ t('Unpaid') }}</span>
                    <span
                        class="material-symbols-outlined text-[20px] text-amber-600"
                        >schedule</span
                    >
                </div>
                <div
                    class="mt-2 text-2xl font-black text-slate-900 dark:text-slate-100"
                >
                    {{ money(summary.outstanding) }}
                </div>
                <div
                    class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400"
                >
                    {{ summary.overdue }} invoice melewati jatuh tempo
                </div>
            </div>

            <div
                class="rounded-2xl border border-slate-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <div
                    class="flex items-center justify-between text-xs font-semibold text-slate-500 dark:text-slate-400"
                >
                    <span>{{ t('Paid total') }}</span>
                    <span
                        class="material-symbols-outlined text-[20px] text-emerald-600"
                        >task_alt</span
                    >
                </div>
                <div
                    class="mt-2 text-2xl font-black text-slate-900 dark:text-slate-100"
                >
                    {{ money(summary.paid) }}
                </div>
                <div
                    class="mt-1 text-[11px] font-medium text-emerald-700 dark:text-emerald-400"
                >
                    {{
                        t('Total amount of paid :invoice', {
                            invoice: t(
                                terms.invoice ?? 'Invoices',
                            ).toLowerCase(),
                        })
                    }}
                </div>
            </div>

            <div
                class="rounded-2xl border border-slate-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <div
                    class="flex items-center justify-between text-xs font-semibold text-slate-500 dark:text-slate-400"
                >
                    <span>{{
                        t('Total :invoice', {
                            invoice: t(terms.invoice ?? 'Invoices'),
                        })
                    }}</span>
                    <span
                        class="material-symbols-outlined text-[20px] text-blue-600"
                        >receipt_long</span
                    >
                </div>
                <div
                    class="mt-2 text-2xl font-black text-slate-900 dark:text-slate-100"
                >
                    {{ summary.total }}
                </div>
                <div
                    class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400"
                >
                    {{
                        t('All :invoice statuses', {
                            invoice: t(terms.invoice ?? 'Invoices'),
                        })
                    }}
                </div>
            </div>
        </div>

        <!-- Invoice list -->
        <div
            class="space-y-4 rounded-2xl border border-slate-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
            <div
                class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
            >
                <div>
                    <h2
                        class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100"
                    >
                        {{
                            t(':invoice list', {
                                invoice: t(terms.invoice ?? 'Invoices'),
                            })
                        }}
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{
                            t(':invoice numbers are generated automatically.', {
                                invoice: t(terms.invoice ?? 'Invoices'),
                            })
                        }}
                    </p>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <input
                        v-model="searchQuery"
                        type="search"
                        :placeholder="
                            t('Search number, customer or description...')
                        "
                        :class="[inputClass, 'sm:w-64']"
                    />
                    <div
                        class="flex items-center gap-1 self-start rounded-xl bg-slate-100 p-1 text-xs font-semibold sm:self-auto dark:bg-slate-800"
                    >
                        <button
                            v-for="tab in statusTabs"
                            :key="tab.value"
                            :class="[
                                'rounded-lg px-2.5 py-1.5 whitespace-nowrap transition-all',
                                statusFilter === tab.value
                                    ? 'bg-white font-bold text-slate-900 shadow-xs dark:bg-slate-900 dark:text-slate-100'
                                    : 'text-slate-500 dark:text-slate-400',
                            ]"
                            @click="statusFilter = tab.value"
                        >
                            {{ tab.label }}
                        </button>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead
                        class="border-b border-slate-100 bg-slate-50 font-semibold text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400"
                    >
                        <tr>
                            <th class="px-4 py-3">{{ t('Number') }}</th>
                            <th class="px-3 py-3">{{ t('Customer') }}</th>
                            <th class="px-3 py-3">{{ t('Description') }}</th>
                            <th class="px-3 py-3">{{ t('Due date') }}</th>
                            <th class="px-3 py-3">{{ t('Amount') }}</th>
                            <th class="px-3 py-3">{{ t('Status') }}</th>
                            <th class="px-3 py-3 text-right">
                                {{ t('Actions') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody
                        class="divide-y divide-slate-100 dark:divide-slate-800"
                    >
                        <tr v-if="filteredInvoices.length === 0">
                            <td
                                colspan="7"
                                class="py-8 text-center text-slate-400"
                            >
                                {{
                                    t('No :invoice yet.', {
                                        invoice: t(
                                            terms.invoice ?? 'Invoices',
                                        ).toLowerCase(),
                                    })
                                }}
                            </td>
                        </tr>

                        <tr
                            v-for="invoice in filteredInvoices"
                            :key="invoice.id"
                            class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/50"
                        >
                            <td
                                class="px-4 py-3 font-bold whitespace-nowrap text-slate-900 dark:text-slate-100"
                            >
                                {{ invoice.number }}
                            </td>
                            <td class="px-3 py-3">
                                <div
                                    class="font-semibold text-slate-900 dark:text-slate-100"
                                >
                                    {{ invoice.customerName }}
                                </div>
                                <div
                                    v-if="invoice.customerEmail"
                                    class="text-[11px] text-slate-500 dark:text-slate-400"
                                >
                                    {{ invoice.customerEmail }}
                                </div>
                            </td>
                            <td
                                class="max-w-xs px-3 py-3 text-slate-600 dark:text-slate-300"
                            >
                                {{ invoice.description }}
                            </td>
                            <td
                                :class="[
                                    'px-3 py-3 font-medium whitespace-nowrap',
                                    invoice.isOverdue
                                        ? 'text-rose-600 dark:text-rose-400'
                                        : 'text-slate-600 dark:text-slate-300',
                                ]"
                            >
                                {{ date(invoice.dueAt) }}
                                <span
                                    v-if="invoice.isOverdue"
                                    class="ml-1 text-[10px] font-bold"
                                >
                                    {{ t('(overdue)') }}
                                </span>
                            </td>
                            <td
                                class="px-3 py-3 font-bold whitespace-nowrap text-slate-900 dark:text-slate-100"
                                :title="money(invoice.amount)"
                            >
                                {{ moneyShort(invoice.amount) }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <span
                                    :class="[
                                        'inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-bold',
                                        customerInvoiceStatusClass(
                                            invoice.status,
                                        ),
                                    ]"
                                >
                                    {{ invoice.statusLabel }}
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                <div
                                    class="flex items-center justify-end gap-1 whitespace-nowrap"
                                >
                                    <template v-if="invoice.status === 'draft'">
                                        <button
                                            class="rounded-lg px-2 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                            :title="t('Edit draft')"
                                            @click="openEditModal(invoice)"
                                        >
                                            {{ t('Edit') }}
                                        </button>
                                        <button
                                            class="rounded-lg bg-blue-50 px-2 py-1 text-[11px] font-bold text-blue-700 hover:bg-blue-100 dark:bg-blue-950/60 dark:text-blue-300"
                                            @click="issueInvoice(invoice)"
                                        >
                                            {{ t('Issue') }}
                                        </button>
                                        <button
                                            class="rounded-lg p-1 text-slate-400 hover:text-rose-600"
                                            :title="t('Delete draft')"
                                            @click="removeInvoice(invoice)"
                                        >
                                            <span
                                                class="material-symbols-outlined text-[16px]"
                                                >delete</span
                                            >
                                        </button>
                                    </template>
                                    <template
                                        v-else-if="invoice.status === 'open'"
                                    >
                                        <button
                                            v-if="paymentEnabled"
                                            type="button"
                                            class="rounded-lg bg-blue-600 px-2 py-1 text-[11px] font-bold text-white hover:bg-blue-700 disabled:opacity-60"
                                            :disabled="
                                                payingInvoice === invoice.id
                                            "
                                            @click="payInvoice(invoice)"
                                        >
                                            {{
                                                payingInvoice === invoice.id
                                                    ? t('Opening...')
                                                    : invoice.hasPaymentLink
                                                      ? t('Open link')
                                                      : t('Payment link')
                                            }}
                                        </button>
                                        <button
                                            class="rounded-lg bg-emerald-50 px-2 py-1 text-[11px] font-bold text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-300"
                                            @click="markInvoicePaid(invoice)"
                                        >
                                            {{ t('Mark paid') }}
                                        </button>
                                        <button
                                            class="rounded-lg px-2 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                            @click="voidInvoice(invoice)"
                                        >
                                            {{ t('Void') }}
                                        </button>
                                    </template>
                                    <template
                                        v-else-if="invoice.status === 'paid'"
                                    >
                                        <button
                                            class="rounded-lg bg-rose-50 px-2 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-100 dark:bg-rose-950/60 dark:text-rose-300"
                                            @click="openRefundModal(invoice)"
                                        >
                                            {{ t('Refund') }}
                                        </button>
                                    </template>
                                    <span
                                        v-else
                                        class="text-[11px] text-slate-400"
                                        >—</span
                                    >
                                    <a
                                        v-if="
                                            invoice.publicUrl &&
                                            invoice.status !== 'draft'
                                        "
                                        :href="invoice.publicUrl"
                                        target="_blank"
                                        rel="noopener"
                                        class="rounded-lg p-1 text-slate-400 transition-colors hover:text-blue-600"
                                        :title="t('Open public payment page')"
                                    >
                                        <span
                                            class="material-symbols-outlined text-[16px]"
                                            >open_in_new</span
                                        >
                                    </a>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal: create / edit invoice -->
        <Modal
            :is-open="isModalOpen"
            :title="
                editingInvoice
                    ? t('Edit :invoice draft', {
                          invoice: t(terms.invoice ?? 'Invoices'),
                      })
                    : t('New :invoice', {
                          invoice: t(terms.invoice ?? 'Invoices'),
                      })
            "
            :subtitle="
                t(
                    ':invoice number is generated automatically and saved as a draft.',
                    { invoice: t(terms.invoice ?? 'Invoices') },
                )
            "
            @close="isModalOpen = false"
        >
            <form
                class="space-y-4 text-xs sm:text-sm"
                @submit.prevent="saveInvoice"
            >
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label :class="labelClass">{{
                            t('Customer name *')
                        }}</label>
                        <input
                            v-model="form.customer_name"
                            required
                            :placeholder="t('e.g. Sejahtera Cooperative')"
                            :class="inputClass"
                        />
                        <p
                            v-if="form.errors.customer_name"
                            class="mt-1 text-[11px] text-rose-600"
                        >
                            {{ form.errors.customer_name }}
                        </p>
                    </div>
                    <div>
                        <label :class="labelClass">{{
                            t('Customer email')
                        }}</label>
                        <input
                            v-model="form.customer_email"
                            type="email"
                            :placeholder="t('billing@example.com')"
                            :class="inputClass"
                        />
                        <p
                            v-if="form.errors.customer_email"
                            class="mt-1 text-[11px] text-rose-600"
                        >
                            {{ form.errors.customer_email }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label :class="labelClass">{{
                            t('Phone number')
                        }}</label>
                        <input
                            v-model="form.customer_phone"
                            placeholder="0812-xxxx-xxxx"
                            :class="inputClass"
                        />
                        <p
                            v-if="form.errors.customer_phone"
                            class="mt-1 text-[11px] text-rose-600"
                        >
                            {{ form.errors.customer_phone }}
                        </p>
                    </div>
                    <div>
                        <label :class="labelClass">{{ t('Due date *') }}</label>
                        <input
                            v-model="form.due_at"
                            type="date"
                            required
                            :class="inputClass"
                        />
                        <p
                            v-if="form.errors.due_at"
                            class="mt-1 text-[11px] text-rose-600"
                        >
                            {{ form.errors.due_at }}
                        </p>
                    </div>
                </div>

                <div>
                    <label :class="labelClass">{{ t('Description *') }}</label>
                    <input
                        v-model="form.description"
                        required
                        :placeholder="
                            t('e.g. Design service - first installment')
                        "
                        :class="inputClass"
                    />
                    <p
                        v-if="form.errors.description"
                        class="mt-1 text-[11px] text-rose-600"
                    >
                        {{ form.errors.description }}
                    </p>
                </div>

                <div>
                    <label :class="labelClass">{{ t('Amount (Rp) *') }}</label>
                    <input
                        v-model.number="form.amount"
                        type="number"
                        min="1"
                        required
                        :class="inputClass"
                    />
                    <p
                        v-if="form.errors.amount"
                        class="mt-1 text-[11px] text-rose-600"
                    >
                        {{ form.errors.amount }}
                    </p>
                </div>

                <div>
                    <label :class="labelClass">{{
                        t('Notes (optional)')
                    }}</label>
                    <textarea
                        v-model="form.notes"
                        rows="3"
                        :placeholder="
                            t('Internal notes or payment instructions')
                        "
                        :class="[inputClass, 'h-auto py-2']"
                    ></textarea>
                    <p
                        v-if="form.errors.notes"
                        class="mt-1 text-[11px] text-rose-600"
                    >
                        {{ form.errors.notes }}
                    </p>
                </div>

                <div
                    class="flex items-center justify-end gap-3 border-t border-slate-100 pt-3 dark:border-slate-800"
                >
                    <button
                        type="button"
                        class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                        @click="isModalOpen = false"
                    >
                        {{ t('Cancel') }}
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-[#1e40af] px-5 py-2 text-xs font-bold text-white shadow-sm transition-all hover:bg-blue-700 disabled:opacity-50"
                    >
                        {{
                            form.processing
                                ? t('Saving...')
                                : editingInvoice
                                  ? t('Save changes')
                                  : t('Save draft')
                        }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Modal: catat refund manual -->
        <Modal
            :is-open="refundingInvoice !== null"
            :title="t('Record manual refund')"
            :subtitle="
                refundingInvoice
                    ? `${t(terms.invoice ?? 'Invoices')} ${refundingInvoice.number} · ${money(refundingInvoice.amount)}`
                    : ''
            "
            max-width="max-w-lg"
            @close="refundingInvoice = null"
        >
            <form
                class="space-y-4 text-xs sm:text-sm"
                @submit.prevent="submitRefund"
            >
                <p
                    class="rounded-xl bg-amber-50 p-3 text-xs text-amber-800 dark:bg-amber-950/40 dark:text-amber-300"
                >
                    {{
                        t(
                            'The refund happens outside the app (bank transfer, cash or the Midtrans dashboard). This action only records the refund and marks the :invoice as refunded.',
                            {
                                invoice: t(
                                    terms.invoice ?? 'Invoices',
                                ).toLowerCase(),
                            },
                        )
                    }}
                </p>

                <div>
                    <label :class="labelClass">{{
                        t('Refund reason / notes *')
                    }}</label>
                    <textarea
                        v-model="refundForm.reason"
                        rows="3"
                        required
                        :placeholder="
                            t('e.g. Refunded by bank transfer on ...')
                        "
                        :class="[inputClass, 'h-auto py-2']"
                    ></textarea>
                    <p
                        v-if="refundForm.errors.reason"
                        class="mt-1 text-[11px] text-rose-600"
                    >
                        {{ refundForm.errors.reason }}
                    </p>
                </div>

                <div
                    class="flex items-center justify-end gap-3 border-t border-slate-100 pt-3 dark:border-slate-800"
                >
                    <button
                        type="button"
                        class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                        @click="refundingInvoice = null"
                    >
                        {{ t('Cancel') }}
                    </button>
                    <button
                        type="submit"
                        :disabled="refundForm.processing"
                        class="rounded-xl bg-rose-600 px-5 py-2 text-xs font-bold text-white shadow-sm transition-all hover:bg-rose-700 disabled:opacity-50"
                    >
                        {{
                            refundForm.processing
                                ? t('Saving...')
                                : t('Record refund')
                        }}
                    </button>
                </div>
            </form>
        </Modal>
    </div>
</template>
