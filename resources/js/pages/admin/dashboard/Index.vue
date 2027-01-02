<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import PendingInvitationsModal from '@/components/PendingInvitationsModal.vue';
import { useFeatures } from '@/composables/useFeatures';
import { useFormat } from '@/composables/useFormat';
import { usePermission } from '@/composables/usePermission';
import { useTranslations } from '@/composables/useTranslations';
import { show as billingShow } from '@/routes/billing';
import { edit as companyProfileEdit } from '@/routes/company-profile';
import { index as contentsIndex } from '@/routes/contents';
import { index as leadsIndex } from '@/routes/leads';
import { index as projectsIndex } from '@/routes/projects';
import { companyProfile as publicCompanyProfile } from '@/routes/public';
import {
    index as settingsIndex,
    industry as industryRoute,
} from '@/routes/settings';
import type {
    ActivityLog,
    ContentItem,
    DashboardInvitation,
    Lead,
    Project,
    Transaction,
} from '@/types';
import { contentStatusClass, projectStatusClass } from '@/utils/formatters';

/**
 * Operational dashboard.
 *
 * Ported from `DashboardPage.tsx`. This page lives under `admin/` on purpose:
 * `app.ts` picks the layout from the component name, so the old root-level
 * `Dashboard.vue` rendered inside the starter kit shell — "Laravel" branding and
 * no module navigation — while every other page showed the Alfatech shell
 * (see docs/IMPLEMENTATION_PLAN.md TBD-07).
 *
 * Fake data from the template was replaced with real derivations:
 * - The month selector listed hardcoded months (`Oktober 2024`, …). It is now
 *   built from the months actually present in the ledger.
 * - "+18.2% vs bln lalu" and "Target Q4: 82% tercapai" were hardcoded. The
 *   month-over-month figure is now computed, and the target line is gone.
 * - "Kapasitas Tim 85% Terutilisasi" was hardcoded; the card now shows the
 *   average progress of active projects.
 * - `winRate` fell back to a fake `68`; it is now `null` (rendered as `-`) when
 *   nothing has been closed.
 * - "Unduh Laporan" really downloads the selected month's ledger as CSV.
 * - Relative timestamps only render after mount so SSR output matches the first
 *   client render (ADR-19).
 */
const props = defineProps<{
    projects: Project[];
    leads: Lead[];
    contents: ContentItem[];
    transactions: Transaction[];
    activityLogs: ActivityLog[];
    pendingInvitations?: DashboardInvitation[];
    onboarding: {
        profileReady: boolean;
        templateLabel: string;
    };
    googleAnalytics: {
        connected: boolean;
        canConfigure: boolean;
    };
}>();

const page = usePage();
const teamSlug = computed(() => page.props.currentTeam?.slug ?? '');
const currentUser = computed(() => page.props.auth.user);
const { can: canUseFeature } = useFeatures();
const { can } = usePermission();
const { t } = useTranslations();
const { money, moneyShort, dateTime, timeAgo, locale } = useFormat();
const terms = computed(() => page.props.terms);

// Business-type picker inside the Basic onboarding (TBU C3). Only the wording
// of the tenant changes; the plan and the data stay exactly the same.
const industries = computed(() => page.props.industries ?? []);
const industryForm = useForm({ industry: page.props.industry ?? '' });

function saveIndustry(): void {
    industryForm.put(industryRoute.url({ current_team: teamSlug.value }), {
        preserveScroll: true,
    });
}

const hasKpiCards = computed(
    () =>
        canUseFeature('finance') ||
        canUseFeature('project_management') ||
        canUseFeature('lead_management'),
);

const hasLeftColumn = computed(
    () =>
        canUseFeature('project_management') || canUseFeature('lead_management'),
);

const showBasicOnboarding = computed(
    () =>
        !hasLeftColumn.value &&
        !canUseFeature('content_planner') &&
        !canUseFeature('finance'),
);

const publicPageUrl = computed(() =>
    publicCompanyProfile.url({ team: teamSlug.value }),
);

const mounted = ref(false);
const selectedMonth = ref('');

onMounted(() => {
    mounted.value = true;
});

/** `YYYY-MM` keys present in the ledger, newest first. */
const monthKeys = computed(() => {
    const keys = new Set<string>();

    props.transactions.forEach((transaction) => {
        if (transaction.date) {
            keys.add(transaction.date.slice(0, 7));
        }
    });

    return Array.from(keys).sort((a, b) => b.localeCompare(a));
});

const activeMonth = computed(
    () => selectedMonth.value || monthKeys.value[0] || '',
);

function formatMonthLabel(key: string): string {
    const [year, month] = key.split('-').map(Number);

    if (!year || !month) {
        return key;
    }

    return new Intl.DateTimeFormat(locale.value, {
        month: 'long',
        year: 'numeric',
    }).format(new Date(year, month - 1, 1));
}

const monthOptions = computed(() =>
    monthKeys.value.map((key) => ({
        value: key,
        label: formatMonthLabel(key),
    })),
);

function sumByType(
    transactions: Transaction[],
    type: 'income' | 'expense',
): number {
    return transactions
        .filter((transaction) => transaction.type === type)
        .reduce((total, transaction) => total + transaction.amount, 0);
}

const totalRevenue = computed(() => sumByType(props.transactions, 'income'));
const totalExpense = computed(() => sumByType(props.transactions, 'expense'));
const netProfit = computed(() => totalRevenue.value - totalExpense.value);
const profitMargin = computed(() =>
    totalRevenue.value > 0
        ? ((netProfit.value / totalRevenue.value) * 100).toFixed(1)
        : '0.0',
);

const monthTransactions = computed(() =>
    props.transactions.filter((transaction) =>
        transaction.date?.startsWith(activeMonth.value),
    ),
);

const monthRevenue = computed(() =>
    sumByType(monthTransactions.value, 'income'),
);

/** Calendar month before the selected one, if the ledger has it. */
const previousMonthRevenue = computed(() => {
    const [year, month] = activeMonth.value.split('-').map(Number);

    if (!year || !month) {
        return null;
    }

    const date = new Date(year, month - 2, 1);
    const key = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;

    if (!monthKeys.value.includes(key)) {
        return null;
    }

    return sumByType(
        props.transactions.filter((transaction) =>
            transaction.date?.startsWith(key),
        ),
        'income',
    );
});

const monthOverMonth = computed(() => {
    const previous = previousMonthRevenue.value;

    if (previous === null || previous <= 0) {
        return null;
    }

    return ((monthRevenue.value - previous) / previous) * 100;
});

const activeProjects = computed(() =>
    props.projects.filter(
        (project) =>
            project.status === 'development' ||
            project.status === 'review' ||
            project.status === 'deal',
    ),
);

const devProjectsCount = computed(
    () =>
        activeProjects.value.filter(
            (project) => project.status === 'development',
        ).length,
);

const reviewProjectsCount = computed(
    () =>
        activeProjects.value.filter((project) => project.status === 'review')
            .length,
);

const averageProgress = computed(() => {
    if (activeProjects.value.length === 0) {
        return 0;
    }

    const total = activeProjects.value.reduce(
        (sum, project) => sum + project.progress,
        0,
    );

    return Math.round(total / activeProjects.value.length);
});

const urgentProjects = computed(() =>
    [...activeProjects.value]
        .sort((a, b) =>
            (a.deadline ?? '9999-12-31').localeCompare(
                b.deadline ?? '9999-12-31',
            ),
        )
        .slice(0, 5),
);

const openPipelineValue = computed(() =>
    props.leads
        .filter((lead) => lead.status !== 'won' && lead.status !== 'lost')
        .reduce((total, lead) => total + lead.estimatedValue, 0),
);

const closedLeads = computed(() =>
    props.leads.filter(
        (lead) => lead.status === 'won' || lead.status === 'lost',
    ),
);

const winRate = computed(() => {
    if (closedLeads.value.length === 0) {
        return null;
    }

    const won = closedLeads.value.filter(
        (lead) => lead.status === 'won',
    ).length;

    return Math.round((won / closedLeads.value.length) * 100);
});

const funnel = computed(() => [
    {
        label: t('New contacts'),
        hint: t('Inbound'),
        value: props.leads.filter(
            (lead) => lead.status === 'new' || lead.status === 'contacted',
        ).length,
        class: 'bg-blue-50/60 border-blue-100 text-blue-700 dark:bg-blue-950/40 dark:border-blue-900/50 dark:text-blue-300',
    },
    {
        label: t('Follow up & meeting'),
        hint: t('Solution presentation'),
        value: props.leads.filter(
            (lead) => lead.status === 'follow_up' || lead.status === 'meeting',
        ).length,
        class: 'bg-amber-50/60 border-amber-100 text-amber-700 dark:bg-amber-950/40 dark:border-amber-900/50 dark:text-amber-300',
    },
    {
        label: t('Proposal & negotiation'),
        hint: t('Closing stage'),
        value: props.leads.filter(
            (lead) =>
                lead.status === 'proposal' || lead.status === 'negotiation',
        ).length,
        class: 'bg-indigo-50/60 border-indigo-100 text-indigo-700 dark:bg-indigo-950/40 dark:border-indigo-900/50 dark:text-indigo-300',
    },
    {
        label: t('Won'),
        hint: t('New deal'),
        value: props.leads.filter((lead) => lead.status === 'won').length,
        class: 'bg-emerald-50/60 border-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:border-emerald-900/50 dark:text-emerald-300',
    },
]);

const scheduledContents = computed(() => props.contents.slice(0, 3));

function progressBarClass(progress: number): string {
    if (progress > 80) {
        return 'bg-emerald-500';
    }

    if (progress > 50) {
        return 'bg-blue-600';
    }

    return 'bg-amber-500';
}

function logIcon(entityType: string): string {
    return (
        {
            transaction: 'payments',
            project: 'folder',
            lead: 'person',
            content: 'share',
            portfolio: 'work',
            company_profile: 'apartment',
            task: 'checklist',
        }[entityType] ?? 'notifications'
    );
}

function exportReport(): void {
    const header = [
        t('Date'),
        t('Type'),
        t('Category'),
        t('Description'),
        t(terms.value.project ?? 'Projects'),
        t('Amount'),
    ];
    const rows = monthTransactions.value.map((transaction) => [
        transaction.date,
        transaction.typeLabel,
        transaction.categoryLabel,
        transaction.description,
        transaction.projectName ?? '',
        String(transaction.amount),
    ]);

    const summary = [
        ['', '', '', '', '', ''],
        [t('Summary'), formatMonthLabel(activeMonth.value), '', '', '', ''],
        [t('Income'), '', '', '', '', String(monthRevenue.value)],
        [
            t('Expense'),
            '',
            '',
            '',
            '',
            String(sumByType(monthTransactions.value, 'expense')),
        ],
    ];

    const csv = [header, ...rows, ...summary]
        .map((row) =>
            row.map((cell) => `"${cell.replace(/"/g, '""')}"`).join(','),
        )
        .join('\r\n');

    // The BOM keeps Excel from mangling the Indonesian characters.
    const blob = new Blob([`\uFEFF${csv}`], {
        type: 'text/csv;charset=utf-8;',
    });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = `laporan-${activeMonth.value || t('all')}.csv`;
    link.click();
    URL.revokeObjectURL(url);
}
</script>

<template>
    <Head :title="t('Dashboard')" />

    <PendingInvitationsModal
        v-if="pendingInvitations && pendingInvitations.length > 0"
        :invitations="pendingInvitations"
    />

    <div class="space-y-6 pb-12">
        <!-- Greeting & controls -->
        <div
            class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-100 bg-white p-5 shadow-xs transition-colors sm:p-6 md:flex-row md:items-center dark:border-slate-800 dark:bg-slate-900"
        >
            <div>
                <div class="mb-1 flex items-center gap-2">
                    <h1
                        class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl dark:text-slate-100"
                    >
                        {{
                            t('Welcome, :name', {
                                name: currentUser?.name ?? '',
                            })
                        }}
                    </h1>
                    <span
                        class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300"
                    >
                        <span
                            class="mr-1.5 h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"
                        ></span>
                        {{ t('System live') }}
                    </span>
                </div>
                <p
                    class="max-w-2xl text-xs leading-relaxed text-slate-500 sm:text-sm dark:text-slate-400"
                >
                    {{
                        t(
                            'Operational summary of your pipeline and work status for :team.',
                            {
                                team:
                                    page.props.currentTeam?.name ??
                                    t('this team'),
                            },
                        )
                    }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <Link
                    v-if="props.googleAnalytics.connected"
                    :href="settingsIndex.url({ current_team: teamSlug })"
                    class="flex items-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 transition-colors hover:border-blue-300 hover:bg-blue-100 dark:border-blue-900 dark:bg-blue-950/60 dark:text-blue-300 dark:hover:bg-blue-950"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >monitoring</span
                    >
                    <span>{{ t('Google Analytics is active') }}</span>
                </Link>

                <template v-if="canUseFeature('finance')">
                    <select
                        v-if="monthOptions.length > 0"
                        v-model="selectedMonth"
                        :class="[
                            'cursor-pointer rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 focus:ring-2 focus:ring-blue-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200',
                        ]"
                    >
                        <option
                            v-for="month in monthOptions"
                            :key="month.value"
                            :value="month.value"
                        >
                            {{ month.label }}
                        </option>
                    </select>

                    <button
                        type="button"
                        class="flex items-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                        @click="exportReport"
                    >
                        <span class="material-symbols-outlined text-[18px]"
                            >download</span
                        >
                        <span class="hidden sm:inline">{{
                            t('Download report')
                        }}</span>
                    </button>
                </template>

                <a
                    v-else-if="showBasicOnboarding"
                    :href="publicPageUrl"
                    target="_blank"
                    rel="noreferrer"
                    class="flex items-center gap-1.5 rounded-xl bg-[#1e40af] px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >open_in_new</span
                    >
                    <span>{{ t('Open public website') }}</span>
                </a>
            </div>
        </div>

        <!-- Basic onboarding -->
        <div
            v-if="showBasicOnboarding"
            class="rounded-2xl border border-slate-100 bg-white p-5 shadow-xs sm:p-6 dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2
                        class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100"
                    >
                        {{ t('Get your website started') }}
                    </h2>
                    <p
                        class="mt-1 max-w-2xl text-xs leading-relaxed text-slate-500 dark:text-slate-400"
                    >
                        {{
                            t(
                                'The Basic plan focuses on your profile and public website. Finish these three steps to go live.',
                            )
                        }}
                    </p>
                </div>
                <Link
                    :href="billingShow.url({ current_team: teamSlug })"
                    class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 hover:border-blue-200 hover:text-blue-700 dark:border-slate-700 dark:text-slate-300 dark:hover:text-blue-400"
                >
                    {{ t('View my plan') }}
                </Link>
            </div>

            <div
                v-if="can('canUpdateTeam')"
                class="mt-4 flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 p-3 dark:border-slate-700"
            >
                <span
                    class="material-symbols-outlined text-[18px] text-slate-500 dark:text-slate-400"
                    >storefront</span
                >
                <label
                    for="onboarding_industry"
                    class="text-xs font-semibold text-slate-600 dark:text-slate-300"
                >
                    {{ t('Business type') }}
                </label>
                <select
                    id="onboarding_industry"
                    v-model="industryForm.industry"
                    data-test="onboarding-industry"
                    :disabled="industryForm.processing"
                    class="h-8 rounded-lg border border-slate-200 bg-white px-2 text-xs font-medium text-slate-900 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                >
                    <option
                        v-for="option in industries"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ t(option.label) }}
                    </option>
                </select>
                <button
                    type="button"
                    data-test="save-onboarding-industry"
                    :disabled="
                        industryForm.processing ||
                        industryForm.industry === (page.props.industry ?? '')
                    "
                    class="rounded-lg bg-[#1e40af] px-3 py-1.5 text-xs font-bold text-white transition-all hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                    @click="saveIndustry"
                >
                    {{ t('Save') }}
                </button>
                <span class="text-xs text-slate-500 dark:text-slate-400">
                    {{
                        t(
                            'Choose the vocabulary this tenant uses across its menus.',
                        )
                    }}
                </span>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-3 lg:grid-cols-3">
                <div
                    class="rounded-xl border p-4"
                    :class="
                        props.onboarding.profileReady
                            ? 'border-emerald-200 bg-emerald-50/60 dark:border-emerald-900 dark:bg-emerald-950/30'
                            : 'border-slate-200 bg-slate-50/60 dark:border-slate-700 dark:bg-slate-800/40'
                    "
                >
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="text-[11px] font-bold tracking-wide text-slate-500 uppercase dark:text-slate-400"
                            >{{ t('Step :number', { number: 1 }) }}</span
                        >
                        <span
                            v-if="props.onboarding.profileReady"
                            class="material-symbols-outlined text-[20px] text-emerald-600 dark:text-emerald-400"
                            >check_circle</span
                        >
                    </div>
                    <h3
                        class="mt-2 text-sm font-bold text-slate-900 dark:text-slate-100"
                    >
                        {{ t('Complete your profile') }}
                    </h3>
                    <p
                        class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400"
                    >
                        {{
                            t(
                                'Fill in description, services, products, contact and FAQ so visitors get to know your business.',
                            )
                        }}
                    </p>
                    <Link
                        :href="
                            companyProfileEdit.url({
                                current_team: teamSlug,
                            })
                        "
                        class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-blue-700 hover:underline dark:text-blue-400"
                    >
                        {{
                            props.onboarding.profileReady
                                ? t('Edit profile')
                                : t('Complete profile')
                        }}
                        <span class="material-symbols-outlined text-[15px]"
                            >arrow_forward</span
                        >
                    </Link>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 dark:border-slate-700 dark:bg-slate-800/40"
                >
                    <span
                        class="text-[11px] font-bold tracking-wide text-slate-500 uppercase dark:text-slate-400"
                        >{{ t('Step :number', { number: 2 }) }}</span
                    >
                    <h3
                        class="mt-2 text-sm font-bold text-slate-900 dark:text-slate-100"
                    >
                        {{ t('Choose a public page template') }}
                    </h3>
                    <p
                        class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400"
                    >
                        {{ t('Active template:') }}
                        <strong class="text-slate-700 dark:text-slate-200">{{
                            props.onboarding.templateLabel
                        }}</strong
                        >{{
                            '. ' +
                            t(
                                'Change it any time without touching your content.',
                            )
                        }}
                    </p>
                    <Link
                        :href="settingsIndex.url({ current_team: teamSlug })"
                        class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-blue-700 hover:underline dark:text-blue-400"
                    >
                        {{ t('Set up template') }}
                        <span class="material-symbols-outlined text-[15px]"
                            >arrow_forward</span
                        >
                    </Link>
                </div>

                <div
                    class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 dark:border-slate-700 dark:bg-slate-800/40"
                >
                    <span
                        class="text-[11px] font-bold tracking-wide text-slate-500 uppercase dark:text-slate-400"
                        >{{ t('Step :number', { number: 3 }) }}</span
                    >
                    <h3
                        class="mt-2 text-sm font-bold text-slate-900 dark:text-slate-100"
                    >
                        {{ t('Open your public website') }}
                    </h3>
                    <p
                        class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400"
                    >
                        {{
                            t(
                                'Once profile and template look right, share your website link.',
                            )
                        }}
                    </p>
                    <a
                        :href="publicPageUrl"
                        target="_blank"
                        rel="noreferrer"
                        class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-blue-700 hover:underline dark:text-blue-400"
                    >
                        {{ t('Open /p/:slug', { slug: teamSlug }) }}
                        <span class="material-symbols-outlined text-[15px]"
                            >open_in_new</span
                        >
                    </a>
                </div>
            </div>
        </div>

        <!-- Google Analytics: included in the plan, but the tenant owns the property -->
        <div
            v-if="
                props.googleAnalytics.canConfigure &&
                !props.googleAnalytics.connected
            "
            class="flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-xs sm:p-6 dark:border-amber-900 dark:bg-amber-950/40"
        >
            <div class="flex items-start gap-3">
                <span
                    class="material-symbols-outlined text-[22px] text-amber-600 dark:text-amber-400"
                    >monitoring</span
                >
                <div>
                    <h2
                        class="text-base font-bold text-slate-900 dark:text-slate-100"
                    >
                        {{ t('Connect Google Analytics') }}
                    </h2>
                    <p
                        class="mt-1 max-w-2xl text-xs leading-relaxed text-slate-600 dark:text-slate-300"
                    >
                        {{
                            t(
                                'Your plan includes Google Analytics, but the public page',
                            )
                        }}
                        <code class="font-mono">/p/{{ teamSlug }}</code>
                        {{
                            t(
                                'is not connected to any property yet. Paste the Measurement ID from your Google Analytics 4 property so visitor traffic is recorded.',
                            )
                        }}
                    </p>
                </div>
            </div>
            <Link
                :href="settingsIndex.url({ current_team: teamSlug })"
                class="flex items-center gap-1.5 rounded-xl bg-[#1e40af] px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
            >
                <span>{{ t('Connect now') }}</span>
                <span class="material-symbols-outlined text-[18px]"
                    >arrow_forward</span
                >
            </Link>
        </div>

        <!-- KPI cards -->
        <div
            v-if="hasKpiCards"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4"
        >
            <div
                v-if="canUseFeature('finance')"
                class="flex flex-col justify-between rounded-2xl border border-slate-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex items-start justify-between">
                    <span
                        class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                    >
                        {{
                            t('Revenue in :month', {
                                month: activeMonth
                                    ? formatMonthLabel(activeMonth)
                                    : t('All time'),
                            })
                        }}
                    </span>
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300"
                    >
                        <span class="material-symbols-outlined text-[20px]"
                            >payments</span
                        >
                    </div>
                </div>
                <div class="mt-3">
                    <div
                        class="text-xl font-black tracking-tight text-slate-900 sm:text-2xl dark:text-slate-100"
                    >
                        {{ money(monthRevenue) }}
                    </div>
                    <div
                        v-if="monthOverMonth !== null"
                        :class="[
                            'mt-1 flex items-center gap-1 text-xs font-bold',
                            monthOverMonth >= 0
                                ? 'text-emerald-700 dark:text-emerald-400'
                                : 'text-rose-600 dark:text-rose-400',
                        ]"
                    >
                        <span class="material-symbols-outlined text-[16px]">
                            {{
                                monthOverMonth >= 0
                                    ? 'trending_up'
                                    : 'trending_down'
                            }}
                        </span>
                        <span
                            >{{ monthOverMonth >= 0 ? '+' : ''
                            }}{{ monthOverMonth.toFixed(1) }}%</span
                        >
                        <span class="font-normal text-slate-400">{{
                            t('vs previous month')
                        }}</span>
                    </div>
                    <div v-else class="mt-1 text-xs text-slate-400">
                        {{ t('No previous month to compare') }}
                    </div>
                </div>
                <div
                    class="mt-3 flex justify-between border-t border-slate-100 pt-3 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400"
                >
                    <span>{{ t('Total across all time') }}</span>
                    <span
                        class="font-semibold text-slate-700 dark:text-slate-300"
                    >
                        {{ moneyShort(totalRevenue) }}
                    </span>
                </div>
            </div>

            <div
                v-if="canUseFeature('project_management')"
                class="flex flex-col justify-between rounded-2xl border border-slate-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex items-start justify-between">
                    <span
                        class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                        >{{
                            t('Active :project', {
                                project: t(terms.project ?? 'Projects'),
                            })
                        }}</span
                    >
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300"
                    >
                        <span class="material-symbols-outlined text-[20px]"
                            >rocket_launch</span
                        >
                    </div>
                </div>
                <div class="mt-3">
                    <div
                        class="text-xl font-black tracking-tight text-slate-900 sm:text-2xl dark:text-slate-100"
                    >
                        {{
                            t(':count :project', {
                                count: activeProjects.length,
                                project: t(terms.project ?? 'Projects'),
                            })
                        }}
                    </div>
                    <div
                        class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400"
                    >
                        <span
                            class="font-bold text-indigo-600 dark:text-indigo-400"
                            >{{ devProjectsCount }} Dev</span
                        >
                        &bull; {{ reviewProjectsCount }} UAT / Review
                    </div>
                </div>
                <div
                    class="mt-3 border-t border-slate-100 pt-3 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400"
                >
                    <div class="mb-1 flex justify-between">
                        <span>{{ t('Average progress') }}</span>
                        <span
                            class="font-semibold text-slate-700 dark:text-slate-300"
                            >{{ averageProgress }}%</span
                        >
                    </div>
                    <div
                        class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                    >
                        <div
                            class="h-full rounded-full bg-indigo-600 dark:bg-indigo-500"
                            :style="{ width: `${averageProgress}%` }"
                        ></div>
                    </div>
                </div>
            </div>

            <div
                v-if="canUseFeature('lead_management')"
                class="flex flex-col justify-between rounded-2xl border border-slate-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex items-start justify-between">
                    <span
                        class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                        >{{
                            t('Pipeline :lead', {
                                lead: t(terms.lead ?? 'Leads / CRM'),
                            })
                        }}</span
                    >
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300"
                    >
                        <span class="material-symbols-outlined text-[20px]"
                            >filter_alt</span
                        >
                    </div>
                </div>
                <div class="mt-3">
                    <div
                        class="text-xl font-black tracking-tight text-slate-900 sm:text-2xl dark:text-slate-100"
                    >
                        {{ leads.length }} Prospek
                    </div>
                    <div
                        class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400"
                    >
                        {{ t('Potential:') }}
                        <span
                            class="font-bold text-slate-800 dark:text-slate-200"
                        >
                            {{ moneyShort(openPipelineValue) }}
                        </span>
                    </div>
                </div>
                <div
                    class="mt-3 flex justify-between border-t border-slate-100 pt-3 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400"
                >
                    <span>{{ t('Win rate') }}</span>
                    <span
                        class="font-bold text-emerald-700 dark:text-emerald-400"
                    >
                        {{
                            winRate === null
                                ? '-'
                                : t(':rate% won', { rate: winRate })
                        }}
                    </span>
                </div>
            </div>

            <div
                v-if="canUseFeature('finance')"
                class="flex flex-col justify-between rounded-2xl border border-slate-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex items-start justify-between">
                    <span
                        class="text-xs font-semibold text-slate-500 dark:text-slate-400"
                        >{{ t('Estimated net profit') }}</span
                    >
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300"
                    >
                        <span class="material-symbols-outlined text-[20px]"
                            >query_stats</span
                        >
                    </div>
                </div>
                <div class="mt-3">
                    <div
                        :class="[
                            'text-xl font-black tracking-tight sm:text-2xl',
                            netProfit < 0
                                ? 'text-rose-700 dark:text-rose-400'
                                : 'text-emerald-700 dark:text-emerald-400',
                        ]"
                    >
                        {{ money(netProfit) }}
                    </div>
                    <div
                        class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400"
                    >
                        {{ t('Net margin:') }}
                        <span
                            class="font-bold text-slate-800 dark:text-slate-200"
                            >{{ profitMargin }}%</span
                        >
                    </div>
                </div>
                <div
                    class="mt-3 flex justify-between border-t border-slate-100 pt-3 text-[11px] text-slate-500 dark:border-slate-800 dark:text-slate-400"
                >
                    <span>{{ t('Operating costs') }}</span>
                    <span
                        class="font-semibold text-rose-600 dark:text-rose-400"
                    >
                        {{ moneyShort(totalExpense) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Main grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div v-if="hasLeftColumn" class="space-y-6 lg:col-span-8">
                <!-- Active projects -->
                <div
                    v-if="canUseFeature('project_management')"
                    class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900"
                >
                    <div
                        class="flex items-center justify-between border-b border-slate-100 p-5 dark:border-slate-800"
                    >
                        <div>
                            <h2
                                class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100"
                            >
                                {{
                                    t(
                                        'Running :project and approaching deadline',
                                        {
                                            project: t(
                                                terms.project ?? 'Projects',
                                            ),
                                        },
                                    )
                                }}
                            </h2>
                            <p
                                class="text-xs text-slate-500 dark:text-slate-400"
                            >
                                {{
                                    t(
                                        'Track the deliverable, progress and owner of each item.',
                                    )
                                }}
                            </p>
                        </div>
                        <Link
                            :href="
                                projectsIndex.url({ current_team: teamSlug })
                            "
                            class="flex items-center gap-1 text-xs font-bold text-blue-700 hover:text-blue-800 dark:text-blue-400"
                        >
                            <span>{{
                                t('View all :project', {
                                    project: t(terms.project ?? 'Projects'),
                                })
                            }}</span>
                            <span class="material-symbols-outlined text-[16px]"
                                >arrow_forward</span
                            >
                        </Link>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead
                                class="border-b border-slate-100 bg-slate-50/75 font-semibold text-slate-500 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400"
                            >
                                <tr>
                                    <th class="px-4 py-3">
                                        {{
                                            t(':project name & client', {
                                                project: t(
                                                    terms.project ?? 'Projects',
                                                ),
                                            })
                                        }}
                                    </th>
                                    <th class="px-3 py-3">
                                        {{ t('Progress') }}
                                    </th>
                                    <th class="px-3 py-3">
                                        {{ t('Deadline') }}
                                    </th>
                                    <th class="px-3 py-3">{{ t('PIC') }}</th>
                                    <th class="px-3 py-3">{{ t('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody
                                class="divide-y divide-slate-100 dark:divide-slate-800"
                            >
                                <tr v-if="urgentProjects.length === 0">
                                    <td
                                        colspan="5"
                                        class="py-8 text-center text-slate-400"
                                    >
                                        {{
                                            t('No active :project yet.', {
                                                project: t(
                                                    terms.project ?? 'Projects',
                                                ).toLowerCase(),
                                            })
                                        }}
                                    </td>
                                </tr>

                                <tr
                                    v-for="project in urgentProjects"
                                    :key="project.id"
                                    class="transition-colors hover:bg-slate-50/60 dark:hover:bg-slate-800/40"
                                >
                                    <td class="max-w-[200px] px-4 py-3">
                                        <div
                                            class="truncate font-bold text-slate-900 dark:text-slate-100"
                                        >
                                            {{ project.name }}
                                        </div>
                                        <div
                                            class="truncate text-[11px] text-slate-500 dark:text-slate-400"
                                        >
                                            {{
                                                project.clientName ??
                                                t('No client')
                                            }}
                                        </div>
                                    </td>
                                    <td class="min-w-[120px] px-3 py-3">
                                        <div
                                            class="mb-1 text-[11px] font-bold text-slate-700 dark:text-slate-300"
                                        >
                                            {{ project.progress }}%
                                        </div>
                                        <div
                                            class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                                        >
                                            <div
                                                :class="[
                                                    'h-full rounded-full',
                                                    progressBarClass(
                                                        project.progress,
                                                    ),
                                                ]"
                                                :style="{
                                                    width: `${project.progress}%`,
                                                }"
                                            ></div>
                                        </div>
                                    </td>
                                    <td
                                        class="px-3 py-3 font-medium whitespace-nowrap text-slate-700 dark:text-slate-300"
                                    >
                                        {{ project.deadline ?? '-' }}
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap">
                                        <div class="flex items-center gap-1.5">
                                            <div
                                                class="flex h-5 w-5 items-center justify-center rounded-full bg-blue-100 text-[10px] font-bold text-blue-800 dark:bg-blue-900 dark:text-blue-200"
                                            >
                                                {{
                                                    (
                                                        project.picName ?? '?'
                                                    ).charAt(0)
                                                }}
                                            </div>
                                            <span
                                                class="max-w-[90px] truncate text-slate-700 dark:text-slate-300"
                                            >
                                                {{
                                                    project.picName ??
                                                    t('No PIC yet')
                                                }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap">
                                        <span
                                            :class="[
                                                'inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-semibold',
                                                projectStatusClass(
                                                    project.status,
                                                ),
                                            ]"
                                        >
                                            <span
                                                class="mr-1.5 h-1.5 w-1.5 rounded-full bg-current"
                                            ></span>
                                            {{ project.statusLabel }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- CRM funnel -->
                <div
                    v-if="canUseFeature('lead_management')"
                    class="rounded-2xl border border-slate-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h2
                                class="text-base font-bold tracking-tight text-slate-900 dark:text-slate-100"
                            >
                                {{ t('Pipeline overview') }}
                            </h2>
                            <p
                                class="text-xs text-slate-500 dark:text-slate-400"
                            >
                                {{
                                    t(
                                        'Distribution of active prospects across the sales funnel.',
                                    )
                                }}
                            </p>
                        </div>
                        <Link
                            :href="leadsIndex.url({ current_team: teamSlug })"
                            class="flex items-center gap-1 text-xs font-bold text-blue-700 hover:text-blue-800 dark:text-blue-400"
                        >
                            <span>{{
                                t('Open :lead', {
                                    lead: t(terms.lead ?? 'Leads / CRM'),
                                })
                            }}</span>
                            <span class="material-symbols-outlined text-[16px]"
                                >arrow_forward</span
                            >
                        </Link>
                    </div>

                    <div
                        class="grid grid-cols-2 gap-3 text-center sm:grid-cols-4"
                    >
                        <div
                            v-for="bucket in funnel"
                            :key="bucket.label"
                            :class="['rounded-xl border p-3.5', bucket.class]"
                        >
                            <div class="mb-1 text-[11px] font-semibold">
                                {{ bucket.label }}
                            </div>
                            <div
                                class="text-xl font-bold text-slate-900 dark:text-slate-100"
                            >
                                {{ bucket.value }}
                            </div>
                            <div
                                class="mt-1 text-[10px] text-slate-500 dark:text-slate-400"
                            >
                                {{ bucket.hint }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div
                :class="
                    hasLeftColumn
                        ? 'space-y-6 lg:col-span-4'
                        : 'space-y-6 lg:col-span-12'
                "
            >
                <!-- Content schedule -->
                <div
                    v-if="canUseFeature('content_planner')"
                    class="rounded-2xl border border-slate-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h3
                                class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100"
                            >
                                {{
                                    t(':content schedule', {
                                        content: t(terms.content ?? 'Content'),
                                    })
                                }}
                            </h3>
                            <p
                                class="text-[11px] text-slate-500 dark:text-slate-400"
                            >
                                {{
                                    t(
                                        'Editorial pipeline for your latest posts.',
                                    )
                                }}
                            </p>
                        </div>
                        <Link
                            :href="
                                contentsIndex.url({ current_team: teamSlug })
                            "
                            class="text-[11px] font-bold text-blue-700 hover:text-blue-800 dark:text-blue-400"
                        >
                            {{ t('Open calendar') }}
                        </Link>
                    </div>

                    <div class="space-y-3">
                        <div
                            v-if="scheduledContents.length === 0"
                            class="py-4 text-center text-xs text-slate-400"
                        >
                            {{ t('No content planned yet.') }}
                        </div>

                        <div
                            v-for="item in scheduledContents"
                            :key="item.id"
                            class="rounded-xl border border-slate-100 bg-slate-50/40 p-3 text-xs transition-all hover:border-blue-200 hover:bg-white dark:border-slate-800 dark:bg-slate-800/40"
                        >
                            <div
                                class="mb-1.5 flex items-center justify-between"
                            >
                                <span
                                    class="text-[10px] font-bold tracking-wider text-blue-700 uppercase dark:text-blue-400"
                                >
                                    {{ item.platform }}
                                </span>
                                <span
                                    :class="[
                                        'rounded-md px-2 py-0.5 text-[10px] font-semibold',
                                        contentStatusClass(item.status),
                                    ]"
                                >
                                    {{ item.statusLabel }}
                                </span>
                            </div>
                            <div
                                class="mb-1 line-clamp-1 font-bold text-slate-900 dark:text-slate-100"
                            >
                                {{ item.title }}
                            </div>
                            <div
                                class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400"
                            >
                                <span class="flex items-center gap-1">
                                    <span
                                        class="material-symbols-outlined text-[14px]"
                                        >schedule</span
                                    >
                                    {{
                                        item.scheduledAt ??
                                        t('Not scheduled yet')
                                    }}
                                </span>
                                <span>{{
                                    item.assigneeName ?? t('Social media team')
                                }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Activity log -->
                <div
                    class="rounded-2xl border border-slate-100 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h3
                                class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100"
                            >
                                {{ t('Activity & system log') }}
                            </h3>
                            <p
                                class="text-[11px] text-slate-500 dark:text-slate-400"
                            >
                                {{ t('Audit trail of your team activity.') }}
                            </p>
                        </div>
                        <span
                            class="material-symbols-outlined text-[18px] text-slate-400"
                            >history</span
                        >
                    </div>

                    <div class="space-y-4">
                        <div
                            v-if="activityLogs.length === 0"
                            class="py-4 text-center text-xs text-slate-400"
                        >
                            {{ t('No activity yet.') }}
                        </div>

                        <div
                            v-for="log in activityLogs"
                            :key="log.id"
                            class="flex gap-3 text-xs"
                        >
                            <div
                                class="mt-0.5 flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                            >
                                <span
                                    class="material-symbols-outlined text-[16px]"
                                    >{{ logIcon(log.entityType) }}</span
                                >
                            </div>
                            <div class="min-w-0 flex-1">
                                <div
                                    class="truncate font-bold text-slate-900 dark:text-slate-100"
                                >
                                    {{ log.action }}
                                </div>
                                <div
                                    class="mt-0.5 line-clamp-2 text-[11px] leading-relaxed text-slate-600 dark:text-slate-300"
                                >
                                    {{ log.details }}
                                </div>
                                <div class="mt-1 text-[10px] text-slate-400">
                                    {{ log.performedByName ?? t('System') }}
                                    &bull;
                                    <span :title="dateTime(log.createdAt)">
                                        {{
                                            mounted
                                                ? timeAgo(log.createdAt)
                                                : dateTime(log.createdAt)
                                        }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
