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
import { useFormat } from '@/composables/useFormat';
import { useTranslations } from '@/composables/useTranslations';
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

const { t } = useTranslations();
const { money, date: formatDate, dateTime: formatDateTime } = useFormat();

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
        label: t('Total tenants'),
        value: String(props.summary.totalTenants),
        hint: t(':count members|:count members', {
            count: props.summary.totalMembers,
        }),
        icon: Building2,
        tone: 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300',
    },
    {
        label: t('Active tenants'),
        value: String(props.summary.activeTenants),
        hint: t('Not suspended'),
        icon: CheckCircle2,
        tone: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
    },
    {
        label: t('Suspended'),
        value: String(props.summary.suspendedTenants),
        hint: t('Tenant access is closed'),
        icon: PauseCircle,
        tone: 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
    },
    {
        label: t('Active public pages'),
        value: String(props.summary.publicPagesActive),
        hint: t('Publicly accessible'),
        icon: Globe,
        tone: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300',
    },
    {
        label: t('Active subscriptions'),
        value: String(props.summary.activeSubscriptions),
        hint: t(':count trials|:count trials', {
            count: props.summary.trialingSubscriptions,
        }),
        icon: CreditCard,
        tone: 'bg-violet-50 text-violet-700 dark:bg-violet-950/60 dark:text-violet-300',
    },
    {
        label: t('Estimated MRR'),
        value: money(props.summary.mrr),
        hint: t('From active subscriptions'),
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
    <Head :title="t('Tenants')" />

    <div class="flex flex-col space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                variant="small"
                :title="t('Tenants')"
                :description="
                    t(
                        'SaaS operations summary, tenant list, active plans and operator action trail.',
                    )
                "
            />

            <Dialog :open="open" @update:open="handleOpenChange">
                <DialogTrigger as-child>
                    <Button data-test="platform-new-tenant-button">
                        <Plus /> {{ t('New tenant') }}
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
                            <DialogTitle>{{
                                t('Create a new tenant')
                            }}</DialogTitle>
                            <DialogDescription>
                                {{
                                    t(
                                        'A new tenant automatically gets a public page at /p/{slug}. Platform operators are not members of the tenant; fill in the owner email so the Owner invitation goes to a separate tenant account.',
                                    )
                                }}
                            </DialogDescription>
                        </DialogHeader>

                        <div class="grid gap-2">
                            <Label for="name">{{ t('Company name') }}</Label>
                            <Input
                                id="name"
                                name="name"
                                data-test="platform-tenant-name"
                                :placeholder="t('e.g. Sejahtera Cooperative')"
                                required
                            />
                            <InputError :message="errors.name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="owner_email">
                                {{ t('Owner email (optional)') }}
                            </Label>
                            <Input
                                id="owner_email"
                                name="owner_email"
                                type="email"
                                :placeholder="t('owner@example.com')"
                            />
                            <p
                                class="text-xs text-slate-500 dark:text-slate-400"
                            >
                                {{
                                    t(
                                        'The owner receives an invitation to join as the Owner of this tenant.',
                                    )
                                }}
                            </p>
                            <InputError :message="errors.owner_email" />
                        </div>

                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button variant="secondary">{{
                                    t('Cancel')
                                }}</Button>
                            </DialogClose>

                            <Button
                                type="submit"
                                data-test="platform-tenant-submit"
                                :disabled="processing"
                            >
                                {{ t('Create tenant') }}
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
                    :placeholder="t('Search tenant name, slug or plan...')"
                    class="h-9 w-full rounded-xl border border-slate-200 bg-white pr-3 pl-9 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:ring-blue-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
            </div>

            <select
                v-model="statusFilter"
                class="h-9 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:ring-2 focus:ring-blue-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            >
                <option value="all">{{ t('All statuses') }}</option>
                <option value="active">{{ t('Active') }}</option>
                <option value="suspended">{{ t('Suspended') }}</option>
            </select>

            <select
                v-model="planFilter"
                class="h-9 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:ring-2 focus:ring-blue-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
            >
                <option value="all">{{ t('All plans') }}</option>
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
                <X class="h-3.5 w-3.5" /> {{ t('Reset') }}
            </button>

            <span class="ml-auto text-xs text-slate-500 dark:text-slate-400">
                {{
                    t(':shown of :total tenants|:shown of :total tenants', {
                        shown: filteredTenants.length,
                        total: tenants.length,
                    })
                }}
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
                        <th class="px-4 py-3 font-semibold">
                            {{ t('Tenant') }}
                        </th>
                        <th class="px-4 py-3 font-semibold">
                            {{ t('Plan') }}
                        </th>
                        <th class="px-4 py-3 font-semibold">
                            {{ t('Members') }}
                        </th>
                        <th class="px-4 py-3 font-semibold">
                            {{ t('Public page') }}
                        </th>
                        <th class="px-4 py-3 font-semibold">
                            {{ t('Status') }}
                        </th>
                        <th class="px-4 py-3 font-semibold">
                            {{ t('Created') }}
                        </th>
                        <th class="px-4 py-3 font-semibold">
                            <span class="sr-only">{{ t('Actions') }}</span>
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
                                        {{ money(tenant.planPriceMonthly) }}/{{
                                            t('mo')
                                        }}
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
                                        t('No subscription (default plan)')
                                    }}
                                    <template
                                        v-if="
                                            tenant.subscriptionStatus ===
                                                'trialing' &&
                                            tenant.subscriptionPeriodEnd
                                        "
                                    >
                                        ·
                                        {{
                                            t('trial until :date', {
                                                date: formatDate(
                                                    tenant.subscriptionPeriodEnd,
                                                ),
                                            })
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
                                            ? t('Active')
                                            : t('Inactive')
                                    }}
                                </Badge>
                                <Button
                                    data-test="platform-tenant-toggle-public-page"
                                    variant="ghost"
                                    size="sm"
                                    :title="
                                        tenant.publicPageEnabled
                                            ? t('Disable public page')
                                            : t('Enable public page')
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
                                        ? t('Suspended :date', {
                                              date: formatDate(
                                                  tenant.suspendedAt,
                                              ),
                                          })
                                        : undefined
                                "
                                data-test="platform-tenant-suspension-badge"
                            >
                                {{
                                    tenant.suspended
                                        ? t('Suspended')
                                        : t('Active')
                                }}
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
                                    :title="t('Tenant plan & add-ons')"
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
                                            ? t('Reactivate tenant')
                                            : t('Suspend tenant')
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
                                    :title="t('Delete tenant')"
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
                                        ? t('No tenants yet.')
                                        : t('No tenants match the filter.')
                                }}
                            </p>
                            <button
                                v-if="hasFilters"
                                type="button"
                                class="mt-2 text-xs font-bold text-blue-700 hover:underline dark:text-blue-400"
                                @click="resetFilters"
                            >
                                {{ t('Reset filter') }}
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
                            {{ t('Latest operator activity') }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{
                                t(
                                    'Platform action trail: tenants, plans, public pages and landing page.',
                                )
                            }}
                        </p>
                    </div>
                </div>
                <span
                    class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                >
                    {{
                        t(':count entries|:count entries', {
                            count: activities.length,
                        })
                    }}
                </span>
            </div>

            <p
                v-if="activities.length === 0"
                class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400"
            >
                {{ t('No operator activity yet.') }}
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
                                {{ activity.actorName ?? t('System') }}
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
                    <DialogTitle>{{ t('Delete tenant') }}</DialogTitle>
                    <DialogDescription>
                        {{
                            t(
                                'Tenant :name and its public page will be permanently deleted. Members who lose their active team must be invited again.',
                                { name: tenantToDelete?.name ?? '' },
                            )
                        }}
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button
                            variant="secondary"
                            @click="deleteDialogOpen = false"
                        >
                            {{ t('Cancel') }}
                        </Button>
                    </DialogClose>

                    <Button
                        variant="destructive"
                        data-test="platform-tenant-delete-confirm"
                        :disabled="deleting"
                        @click="deleteTenant"
                    >
                        {{ t('Delete tenant') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
