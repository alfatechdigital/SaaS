<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import {
    Activity,
    Building2,
    CheckCircle2,
    Clock,
    CreditCard,
    ExternalLink,
    Globe,
    PauseCircle,
    Plus,
    Search,
    Users,
    Wallet,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    billing as tenantBillingRoute,
    destroy as destroyTenant,
    publicPage as togglePublicPageRoute,
    store,
    suspension as toggleSuspensionRoute,
} from '@/routes/platform/tenants';

type TenantRow = {
    id: number;
    name: string;
    slug: string;
    publicPageEnabled: boolean;
    suspended: boolean;
    suspendedAt: string | null;
    membersCount: number;
    createdAt: string | null;
    planCode: string;
    planName: string;
    planPriceMonthly: number | null;
    subscriptionStatus: string | null;
    subscriptionStatusLabel: string | null;
    subscriptionPeriodEnd: string | null;
    publicUrl: string;
};

type Summary = {
    totalTenants: number;
    activeTenants: number;
    suspendedTenants: number;
    publicPagesActive: number;
    totalMembers: number;
    activeSubscriptions: number;
    trialingSubscriptions: number;
    mrr: number;
};

type ActivityRow = {
    id: number;
    action: string;
    actionLabel: string;
    actorName: string | null;
    actorEmail: string | null;
    targetType: string;
    targetId: string | null;
    details: Record<string, unknown> | null;
    createdAt: string | null;
};

const props = defineProps<{
    tenants: TenantRow[];
    summary: Summary;
    activities: ActivityRow[];
}>();

const open = ref(false);
const formKey = ref(0);

function handleOpenChange(value: boolean) {
    open.value = value;

    if (!value) {
        formKey.value++;
    }
}

const tenantToDelete = ref<TenantRow | null>(null);
const deleteDialogOpen = ref(false);
const deleting = ref(false);

function confirmDelete(tenant: TenantRow) {
    tenantToDelete.value = tenant;
    deleteDialogOpen.value = true;
}

function deleteTenant() {
    if (!tenantToDelete.value) {
        return;
    }

    router.delete(destroyTenant.url(tenantToDelete.value.slug), {
        onStart: () => (deleting.value = true),
        onFinish: () => (deleting.value = false),
        onSuccess: () => (deleteDialogOpen.value = false),
    });
}

/**
 * Moderation (PDR-12): take the tenant's public page offline without touching
 * any of its data.
 */
function togglePublicPage(tenant: TenantRow) {
    router.patch(
        togglePublicPageRoute.url(tenant.slug),
        { enabled: !tenant.publicPageEnabled },
        { preserveScroll: true },
    );
}

/**
 * Suspend a tenant, or lift the suspension (Fase 2, tugas 2.3.4). A suspended
 * tenant keeps all of its data; members simply cannot enter the shell and the
 * public page returns 404.
 */
function toggleSuspension(tenant: TenantRow) {
    router.patch(
        toggleSuspensionRoute.url(tenant.slug),
        { suspended: !tenant.suspended },
        { preserveScroll: true },
    );
}

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));
}

function formatDateTime(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));
}

function formatRupiah(value: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

/**
 * The tenant's billing page in the platform panel (F-8).
 */
function billingUrl(tenant: TenantRow): string {
    return tenantBillingRoute.url(tenant.slug);
}

const search = ref('');
const statusFilter = ref<'all' | 'active' | 'suspended'>('all');
const planFilter = ref('all');

const planOptions = computed(() =>
    Array.from(
        new Map(
            props.tenants.map((tenant) => [tenant.planCode, tenant.planName]),
        ).entries(),
    )
        .map(([code, name]) => ({ code, name }))
        .sort((a, b) => a.name.localeCompare(b.name)),
);

const hasFilters = computed(
    () =>
        search.value.trim() !== '' ||
        statusFilter.value !== 'all' ||
        planFilter.value !== 'all',
);

const filteredTenants = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.tenants.filter((tenant) => {
        if (statusFilter.value === 'active' && tenant.suspended) {
            return false;
        }

        if (statusFilter.value === 'suspended' && !tenant.suspended) {
            return false;
        }

        const tenantPlan = tenant.planCode;

        if (planFilter.value !== 'all' && tenantPlan !== planFilter.value) {
            return false;
        }

        if (query === '') {
            return true;
        }

        return [
            tenant.name,
            tenant.slug,
            tenant.planName,
            tenant.planCode,
            tenant.subscriptionStatusLabel ?? '',
        ]
            .join(' ')
            .toLowerCase()
            .includes(query);
    });
});

function resetFilters() {
    search.value = '';
    statusFilter.value = 'all';
    planFilter.value = 'all';
}

const stats = computed(() => [
    {
        label: 'Total tenant',
        value: String(props.summary.totalTenants),
        hint: `${props.summary.totalMembers} anggota`,
        icon: Building2,
        tone: 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300',
    },
    {
        label: 'Tenant aktif',
        value: String(props.summary.activeTenants),
        hint: 'Tidak disuspend',
        icon: CheckCircle2,
        tone: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
    },
    {
        label: 'Disuspend',
        value: String(props.summary.suspendedTenants),
        hint: 'Akses tenant ditutup',
        icon: PauseCircle,
        tone: 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
    },
    {
        label: 'Halaman publik aktif',
        value: String(props.summary.publicPagesActive),
        hint: 'Bisa diakses publik',
        icon: Globe,
        tone: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300',
    },
    {
        label: 'Langganan aktif',
        value: String(props.summary.activeSubscriptions),
        hint: `${props.summary.trialingSubscriptions} masa uji coba`,
        icon: CreditCard,
        tone: 'bg-violet-50 text-violet-700 dark:bg-violet-950/60 dark:text-violet-300',
    },
    {
        label: 'Estimasi MRR',
        value: formatRupiah(props.summary.mrr),
        hint: 'Dari langganan aktif',
        icon: Wallet,
        tone: 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
    },
]);

function activityDetail(activity: ActivityRow): string {
    const details = activity.details ?? {};
    const parts = [
        details.name,
        details.owner_email,
        details.feature,
        details.code,
        details.key,
    ].filter(
        (value): value is string => typeof value === 'string' && value !== '',
    );

    return parts.join(' · ');
}
</script>
<template>
    <Head title="Tenant" />

    <div class="flex flex-col space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                variant="small"
                title="Tenant"
                description="Ringkasan operasional SaaS, daftar tenant, paket aktif, dan jejak aksi operator."
            />

            <Dialog :open="open" @update:open="handleOpenChange">
                <DialogTrigger as-child>
                    <Button data-test="platform-new-tenant-button">
                        <Plus /> Tenant Baru
                    </Button>
                </DialogTrigger>
                <DialogContent>
                    <Form
                        :key="formKey"
                        v-bind="store.form()"
                        class="space-y-6"
                        v-slot="{ errors, processing }"
                        @success="open = false"
                    >
                        <DialogHeader>
                            <DialogTitle>Buat tenant baru</DialogTitle>
                            <DialogDescription>
                                Tenant baru otomatis mendapat halaman publik di
                                <code>/p/{slug}</code>. Operator platform tidak
                                menjadi anggota tenant; isi email pemilik agar
                                undangan Owner dikirim ke akun tenant terpisah.
                            </DialogDescription>
                        </DialogHeader>

                        <div class="grid gap-2">
                            <Label for="name">Nama perusahaan</Label>
                            <Input
                                id="name"
                                name="name"
                                data-test="platform-tenant-name"
                                placeholder="PT Contoh Sejahtera"
                                required
                            />
                            <InputError :message="errors.name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="owner_email">
                                Email pemilik (opsional)
                            </Label>
                            <Input
                                id="owner_email"
                                name="owner_email"
                                type="email"
                                placeholder="owner@perusahaan.com"
                            />
                            <p
                                class="text-xs text-slate-500 dark:text-slate-400"
                            >
                                Pemilik menerima undangan untuk masuk sebagai
                                Owner tenant ini.
                            </p>
                            <InputError :message="errors.owner_email" />
                        </div>

                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button variant="secondary">Batal</Button>
                            </DialogClose>

                            <Button
                                type="submit"
                                data-test="platform-tenant-submit"
                                :disabled="processing"
                            >
                                Buat tenant
                            </Button>
                        </DialogFooter>
                    </Form>
                </DialogContent>
            </Dialog>
        </div>

        <div
            class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6"
        >
            <div
                v-for="stat in stats"
                :key="stat.label"
                class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex items-start justify-between gap-3">
                    <p
                        class="text-[11px] font-bold tracking-wide text-slate-500 uppercase dark:text-slate-400"
                    >
                        {{ stat.label }}
                    </p>
                    <span
                        class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-xl"
                        :class="stat.tone"
                    >
                        <component :is="stat.icon" class="h-4 w-4" />
                    </span>
                </div>
                <p
                    class="mt-2 truncate text-xl font-bold text-slate-900 dark:text-slate-100"
                    :title="stat.value"
                >
                    {{ stat.value }}
                </p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    {{ stat.hint }}
                </p>
            </div>
        </div>

        <div
            class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="relative min-w-56 flex-1">
                <Search
                    class="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-slate-400"
                />
                <input
                    v-model="search"
                    type="search"
                    placeholder="Cari nama tenant, slug, atau paket..."
                    class="h-9 w-full rounded-xl border border-slate-200 bg-white pr-3 pl-9 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:ring-blue-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
            </div>

            <select
                v-model="statusFilter"
                class="h-9 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:ring-2 focus:ring-blue-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            >
                <option value="all">Semua status</option>
                <option value="active">Aktif</option>
                <option value="suspended">Disuspend</option>
            </select>

            <select
                v-model="planFilter"
                class="h-9 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:ring-2 focus:ring-blue-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            >
                <option value="all">Semua paket</option>
                <option
                    v-for="plan in planOptions"
                    :key="plan.code"
                    :value="plan.code"
                >
                    {{ plan.name }}
                </option>
            </select>

            <button
                v-if="hasFilters"
                type="button"
                class="inline-flex h-9 items-center gap-1.5 rounded-xl px-3 text-xs font-bold text-slate-500 hover:bg-slate-100 hover:text-slate-800 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                @click="resetFilters"
            >
                <X class="h-3.5 w-3.5" /> Reset
            </button>

            <span class="ml-auto text-xs text-slate-500 dark:text-slate-400">
                {{ filteredTenants.length }} dari {{ tenants.length }} tenant
            </span>
        </div>
        <div
            class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
            <table class="w-full text-left text-sm">
                <thead
                    class="bg-slate-50 text-xs tracking-wider text-slate-500 uppercase dark:bg-slate-950/40 dark:text-slate-400"
                >
                    <tr>
                        <th class="px-4 py-3 font-semibold">Tenant</th>
                        <th class="px-4 py-3 font-semibold">Paket</th>
                        <th class="px-4 py-3 font-semibold">Anggota</th>
                        <th class="px-4 py-3 font-semibold">Halaman Publik</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Dibuat</th>
                        <th class="px-4 py-3 font-semibold">
                            <span class="sr-only">Aksi</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="tenant in filteredTenants"
                        :key="tenant.id"
                        data-test="platform-tenant-row"
                        class="border-t border-slate-100 align-top dark:border-slate-800"
                    >
                        <td class="px-4 py-3">
                            <div class="flex items-start gap-2">
                                <span
                                    class="mt-0.5 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300"
                                >
                                    <Building2 class="h-4 w-4" />
                                </span>
                                <div class="min-w-0">
                                    <span
                                        class="font-semibold text-slate-900 dark:text-slate-100"
                                    >
                                        {{ tenant.name }}
                                    </span>
                                    <div
                                        class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400"
                                    >
                                        <code>{{ tenant.slug }}</code>
                                        <a
                                            :href="tenant.publicUrl"
                                            target="_blank"
                                            rel="noreferrer"
                                            class="inline-flex items-center gap-1 hover:text-blue-700 dark:hover:text-blue-400"
                                        >
                                            /p/{{ tenant.slug }}
                                            <ExternalLink class="h-3 w-3" />
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-col gap-1">
                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <Badge variant="secondary">
                                        {{ tenant.planName }}
                                    </Badge>
                                    <span
                                        v-if="tenant.planPriceMonthly !== null"
                                        class="text-xs text-slate-500 dark:text-slate-400"
                                    >
                                        {{
                                            formatRupiah(
                                                tenant.planPriceMonthly,
                                            )
                                        }}/bln
                                    </span>
                                </div>
                                <span
                                    class="text-xs"
                                    :class="
                                        tenant.subscriptionStatusLabel
                                            ? 'text-slate-600 dark:text-slate-300'
                                            : 'text-amber-700 dark:text-amber-400'
                                    "
                                >
                                    {{
                                        tenant.subscriptionStatusLabel ??
                                        'Tanpa langganan (paket default)'
                                    }}
                                    <template
                                        v-if="
                                            tenant.subscriptionStatus ===
                                                'trialing' &&
                                            tenant.subscriptionPeriodEnd
                                        "
                                    >
                                        · trial s.d.
                                        {{
                                            formatDate(
                                                tenant.subscriptionPeriodEnd,
                                            )
                                        }}
                                    </template>
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <span
                                class="inline-flex items-center gap-1.5 text-slate-700 dark:text-slate-300"
                            >
                                <Users class="h-4 w-4 text-slate-400" />
                                {{ tenant.membersCount }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <Badge
                                    :variant="
                                        tenant.publicPageEnabled
                                            ? 'default'
                                            : 'secondary'
                                    "
                                >
                                    {{
                                        tenant.publicPageEnabled
                                            ? 'Aktif'
                                            : 'Nonaktif'
                                    }}
                                </Badge>
                                <Button
                                    data-test="platform-tenant-toggle-public-page"
                                    variant="ghost"
                                    size="sm"
                                    :title="
                                        tenant.publicPageEnabled
                                            ? 'Nonaktifkan halaman publik'
                                            : 'Aktifkan halaman publik'
                                    "
                                    @click="togglePublicPage(tenant)"
                                >
                                    <span
                                        class="material-symbols-outlined text-[18px]"
                                    >
                                        {{
                                            tenant.publicPageEnabled
                                                ? 'visibility_off'
                                                : 'visibility'
                                        }}
                                    </span>
                                </Button>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <Badge
                                :variant="
                                    tenant.suspended ? 'destructive' : 'default'
                                "
                                :title="
                                    tenant.suspendedAt
                                        ? `Disuspend ${formatDate(tenant.suspendedAt)}`
                                        : undefined
                                "
                                data-test="platform-tenant-suspension-badge"
                            >
                                {{ tenant.suspended ? 'Disuspend' : 'Aktif' }}
                            </Badge>
                        </td>
                        <td
                            class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400"
                        >
                            {{ formatDate(tenant.createdAt) }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <Button
                                    as="a"
                                    variant="ghost"
                                    size="sm"
                                    title="Paket & add-on tenant"
                                    data-test="platform-tenant-billing-link"
                                    :href="billingUrl(tenant)"
                                >
                                    <span
                                        class="material-symbols-outlined text-[18px]"
                                    >
                                        workspace_premium
                                    </span>
                                </Button>
                                <Button
                                    data-test="platform-tenant-toggle-suspension"
                                    variant="ghost"
                                    size="sm"
                                    :title="
                                        tenant.suspended
                                            ? 'Aktifkan kembali tenant'
                                            : 'Suspend tenant'
                                    "
                                    @click="toggleSuspension(tenant)"
                                >
                                    <span
                                        class="material-symbols-outlined text-[18px]"
                                    >
                                        {{
                                            tenant.suspended
                                                ? 'play_circle'
                                                : 'pause_circle'
                                        }}
                                    </span>
                                </Button>
                                <Button
                                    data-test="platform-tenant-delete-button"
                                    variant="ghost"
                                    size="sm"
                                    title="Hapus tenant"
                                    @click="confirmDelete(tenant)"
                                >
                                    <span
                                        class="material-symbols-outlined text-[18px]"
                                    >
                                        delete
                                    </span>
                                </Button>
                            </div>
                        </td>
                    </tr>

                    <tr v-if="filteredTenants.length === 0">
                        <td
                            colspan="7"
                            class="px-4 py-10 text-center text-slate-500 dark:text-slate-400"
                        >
                            <p class="font-medium">
                                {{
                                    tenants.length === 0
                                        ? 'Belum ada tenant.'
                                        : 'Tidak ada tenant yang cocok dengan filter.'
                                }}
                            </p>
                            <button
                                v-if="hasFilters"
                                type="button"
                                class="mt-2 text-xs font-bold text-blue-700 hover:underline dark:text-blue-400"
                                @click="resetFilters"
                            >
                                Reset filter
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div
            class="rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
            <div
                class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800"
            >
                <div class="flex items-center gap-2">
                    <span
                        class="flex h-8 w-8 items-center justify-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300"
                    >
                        <Activity class="h-4 w-4" />
                    </span>
                    <div>
                        <h2
                            class="text-sm font-bold text-slate-900 dark:text-slate-100"
                        >
                            Aktivitas operator terbaru
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Jejak aksi platform: tenant, paket, halaman publik,
                            dan landing page.
                        </p>
                    </div>
                </div>
                <span
                    class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                >
                    {{ activities.length }} entri
                </span>
            </div>

            <p
                v-if="activities.length === 0"
                class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400"
            >
                Belum ada aktivitas operator.
            </p>

            <ul v-else class="divide-y divide-slate-100 dark:divide-slate-800">
                <li
                    v-for="activity in activities"
                    :key="activity.id"
                    class="flex flex-wrap items-start justify-between gap-3 px-5 py-3"
                >
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="text-sm font-semibold text-slate-800 dark:text-slate-100"
                            >
                                {{ activity.actionLabel }}
                            </span>
                            <code
                                class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500 dark:bg-slate-800 dark:text-slate-400"
                            >
                                {{ activity.action }}
                            </code>
                        </div>
                        <p
                            v-if="activityDetail(activity)"
                            class="mt-1 text-xs text-slate-600 dark:text-slate-300"
                        >
                            {{ activityDetail(activity) }}
                        </p>
                        <p
                            class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-400 dark:text-slate-500"
                        >
                            <span>
                                {{ activity.actorName ?? 'Sistem' }}
                                <template v-if="activity.actorEmail">
                                    ({{ activity.actorEmail }})
                                </template>
                            </span>
                            <span>·</span>
                            <span class="inline-flex items-center gap-1">
                                <Clock class="h-3 w-3" />
                                {{ formatDateTime(activity.createdAt) }}
                            </span>
                        </p>
                    </div>
                </li>
            </ul>
        </div>

        <Dialog
            :open="deleteDialogOpen"
            @update:open="deleteDialogOpen = $event"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Hapus tenant</DialogTitle>
                    <DialogDescription>
                        Tenant
                        <strong>{{ tenantToDelete?.name }}</strong> beserta
                        halaman publiknya akan dihapus permanen. Anggota yang
                        kehilangan tim aktifnya harus diundang ulang.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button
                            variant="secondary"
                            @click="deleteDialogOpen = false"
                        >
                            Batal
                        </Button>
                    </DialogClose>

                    <Button
                        variant="destructive"
                        data-test="platform-tenant-delete-confirm"
                        :disabled="deleting"
                        @click="deleteTenant"
                    >
                        Hapus tenant
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
