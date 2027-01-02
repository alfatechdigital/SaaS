<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useAppearance, type Appearance } from '@/composables/useAppearance';
import { useFeatures } from '@/composables/useFeatures';
import { show as billingShow } from '@/routes/billing';
import { edit as profileEdit } from '@/routes/profile';
import { edit as securityEdit } from '@/routes/security';
import {
    googleAnalytics as googleAnalyticsRoute,
    industry as industryRoute,
    locale as localeRoute,
    publicTemplate as publicTemplateRoute,
} from '@/routes/settings';
import { useTranslations } from '@/composables/useTranslations';
import { index as teamIndex } from '@/routes/team';
import { edit as whatsappEdit } from '@/routes/whatsapp';

/**
 * Account & system preferences overview.
 *
 * Ported from `SettingsPage.tsx`. Three deviations were necessary:
 *
 * 1. The template's own theme switcher is replaced by `useAppearance()`, which
 *    the rest of the Alfatech shell already uses (cookie + localStorage, with
 *    `HandleAppearance` reading it server-side). Having two independent theme
 *    stores would drift apart.
 * 2. The "Cloud Firestore connection" panel is gone — there is no Firestore any
 *    more, so the panel now reports the real stack (`system` prop) instead of
 *    claiming a connection that does not exist.
 * 3. The active theme is only highlighted after mount. `useAppearance()` reads
 *    localStorage on mount, so rendering the selection during SSR would produce
 *    server/client markup that disagrees (ADR-19). The cards themselves render
 *    identically on both sides; only the highlight waits for mount.
 */
const props = defineProps<{
    system: {
        database: string;
        cache: string;
        queue: string;
        session: string;
        mail: string;
        laravel: string;
        php: string;
    };
    template: string;
    templates: { value: string; label: string; description: string }[];
    canSelectTemplate: boolean;
    publicPageUrl: string;
    googleAnalyticsId: string;
    canUseGoogleAnalytics: boolean;
    tenantLocale: string;
    canUpdateLocale: boolean;
}>();

const page = usePage();
const { t } = useTranslations();
const terms = computed(() => page.props.terms);
const teamSlug = computed(() => page.props.currentTeam?.slug ?? '');
const locales = computed(() => page.props.locales ?? []);
const industries = computed(() => page.props.industries ?? []);
const { appearance, resolvedAppearance, updateAppearance } = useAppearance();
const { limit } = useFeatures();
const canManageTeam = computed(() => (limit('users') ?? 0) > 1);

const templateForm = useForm({ template: props.template });

const activeTemplateLabel = computed(
    () =>
        props.templates.find((option) => option.value === templateForm.template)
            ?.label ?? templateForm.template,
);

function saveTemplate(): void {
    templateForm.put(
        publicTemplateRoute.url({ current_team: teamSlug.value }),
        {
            preserveScroll: true,
        },
    );
}

const analyticsForm = useForm({
    google_analytics_id: props.googleAnalyticsId,
});

function saveGoogleAnalytics(): void {
    analyticsForm.put(
        googleAnalyticsRoute.url({ current_team: teamSlug.value }),
        {
            preserveScroll: true,
        },
    );
}

const localeForm = useForm({ locale: props.tenantLocale });

function saveLocale(): void {
    localeForm.put(localeRoute.url({ current_team: teamSlug.value }), {
        preserveScroll: true,
    });
}

const industryForm = useForm({ industry: page.props.industry ?? '' });

function saveIndustry(): void {
    industryForm.put(industryRoute.url({ current_team: teamSlug.value }), {
        preserveScroll: true,
    });
}

const mounted = ref(false);

onMounted(() => {
    mounted.value = true;
});

const user = computed(() => page.props.auth.user);
const team = computed(() => page.props.currentTeam);

const initials = computed(() =>
    (user.value?.name ?? '?')
        .split(' ')
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join(''),
);

const themeOptions = computed<
    {
        value: Appearance;
        label: string;
        description: string;
        icon: string;
    }[]
>(() => [
    {
        value: 'light',
        label: t('Light mode'),
        description: t('Light scheme for bright rooms'),
        icon: 'light_mode',
    },
    {
        value: 'dark',
        label: t('Dark mode'),
        description: t('Dark scheme for working at night'),
        icon: 'dark_mode',
    },
    {
        value: 'system',
        label: t('Follow system (auto)'),
        description: t('Follows the operating system preference'),
        icon: 'brightness_auto',
    },
]);

function isActiveTheme(value: Appearance): boolean {
    // `mounted` guard: the stored preference lives in localStorage (ADR-19).
    return mounted.value && appearance.value === value;
}

const activeThemeLabel = computed(() => {
    if (!mounted.value) {
        return '';
    }

    return (
        themeOptions.value.find((option) => option.value === appearance.value)
            ?.label ?? ''
    );
});

function toggleQuickTheme(): void {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
}

const systemRows = computed(() => [
    {
        label: t('Database'),
        value: props.system.database,
        detail: 'Eloquent + migrations',
    },
    {
        label: t('Cache'),
        value: props.system.cache,
        detail: t('Application cache store'),
    },
    {
        label: t('Queue'),
        value: props.system.queue,
        detail: t('Background job queue driver'),
    },
    {
        label: t('Session'),
        value: props.system.session,
        detail: t('Login session storage'),
    },
    {
        label: t('Mail'),
        value: props.system.mail,
        detail: t('Transactional email delivery'),
    },
    {
        label: t('Version'),
        value: `Laravel ${props.system.laravel}`,
        detail: `PHP ${props.system.php}`,
    },
]);
</script>

<template>
    <Head :title="t('Settings')" />

    <div class="space-y-6 pb-12">
        <!-- Header -->
        <div
            class="rounded-2xl border border-slate-100 bg-white p-5 shadow-xs transition-colors sm:p-6 dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="mb-1 flex items-center gap-2">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl dark:text-slate-100"
                >
                    {{ t('System, theme & website settings') }}
                </h1>
                <span
                    class="inline-flex items-center rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-800 dark:bg-blue-950 dark:text-blue-300"
                >
                    {{ t('Preferences') }}
                </span>
            </div>
            <p class="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                {{
                    t(
                        'Adjust the interface theme, pick a public website template, review the account and check the system status.',
                    )
                }}
            </p>
        </div>

        <!-- Theme -->
        <div
            class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-xs transition-colors dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="border-b border-slate-100 pb-4 dark:border-slate-800">
                <div class="flex items-center gap-2.5">
                    <span
                        class="material-symbols-outlined text-[22px] text-blue-600 dark:text-blue-400"
                        >palette</span
                    >
                    <div>
                        <h2
                            class="text-base font-bold text-slate-900 dark:text-slate-100"
                        >
                            {{ t('Appearance theme') }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{
                                t(
                                    'The preference is stored in the browser and in a cookie, so the server render reads it too.',
                                )
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <button
                    v-for="option in themeOptions"
                    :key="option.value"
                    type="button"
                    data-test="theme-option"
                    :data-theme="option.value"
                    :aria-pressed="isActiveTheme(option.value)"
                    :class="[
                        'flex flex-col justify-between rounded-2xl border-2 p-4 text-left transition-all',
                        isActiveTheme(option.value)
                            ? 'border-blue-600 bg-blue-50/50 shadow-md ring-2 ring-blue-500/20 dark:border-blue-500 dark:bg-blue-950/30'
                            : 'border-slate-200 bg-slate-50/70 hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800/40 dark:hover:border-slate-600',
                    ]"
                    @click="updateAppearance(option.value)"
                >
                    <div
                        class="mb-3 h-24 w-full overflow-hidden rounded-xl border border-slate-200 bg-[#faf8ff] p-2.5 shadow-xs dark:border-slate-700 dark:bg-slate-950"
                    >
                        <div
                            class="mb-2 flex items-center justify-between border-b border-slate-200 pb-1.5 dark:border-slate-800"
                        >
                            <span
                                class="h-1.5 w-8 rounded bg-slate-300 dark:bg-slate-700"
                            ></span>
                            <span
                                class="h-1.5 w-3 rounded bg-slate-200 dark:bg-slate-700"
                            ></span>
                        </div>
                        <div
                            class="h-6 rounded border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
                        ></div>
                    </div>

                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span
                                class="material-symbols-outlined text-[20px] text-slate-500 dark:text-slate-300"
                            >
                                {{ option.icon }}
                            </span>
                            <div>
                                <h3
                                    class="text-sm font-bold text-slate-900 dark:text-slate-100"
                                >
                                    {{ option.label }}
                                </h3>
                                <p
                                    class="text-[11px] text-slate-500 dark:text-slate-400"
                                >
                                    {{ option.description }}
                                </p>
                            </div>
                        </div>
                        <span
                            v-if="isActiveTheme(option.value)"
                            class="material-symbols-outlined text-[20px] font-bold text-blue-600 dark:text-blue-400"
                        >
                            check_circle
                        </span>
                    </div>
                </button>
            </div>

            <div
                v-if="mounted"
                class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs dark:border-slate-700 dark:bg-slate-800/60"
            >
                <div
                    class="flex items-center gap-2 text-slate-600 dark:text-slate-300"
                >
                    <span
                        class="material-symbols-outlined text-[18px] text-blue-600 dark:text-blue-400"
                        >info</span
                    >
                    <span>
                        {{ t('Current theme:') }}
                        <strong>{{ activeThemeLabel }}</strong>
                        <template v-if="appearance === 'system'">
                            ({{
                                resolvedAppearance === 'dark'
                                    ? t('Dark')
                                    : t('Light')
                            }}
                            {{ t('following the system') }})
                        </template>
                    </span>
                </div>
                <button
                    type="button"
                    class="font-bold text-blue-600 hover:underline dark:text-blue-400"
                    @click="toggleQuickTheme"
                >
                    {{ t('Switch quickly to') }}
                    {{ resolvedAppearance === 'dark' ? t('Light') : t('Dark') }}
                </button>
            </div>
        </div>

        <!-- Public page template (tenant-wide, unlike the browser theme above) -->
        <div
            class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-xs transition-colors dark:border-slate-800 dark:bg-slate-900"
        >
            <div
                class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-800"
            >
                <div class="flex items-center gap-2.5">
                    <span
                        class="material-symbols-outlined text-[22px] text-violet-600 dark:text-violet-400"
                        >dashboard_customize</span
                    >
                    <div>
                        <h2
                            class="text-base font-bold text-slate-900 dark:text-slate-100"
                        >
                            {{ t('Public page template') }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{
                                t(
                                    'Tenant setting: applies to every visitor of the public website, not to the browser preference. The template only changes the layout; the content stays the same.',
                                )
                            }}
                        </p>
                    </div>
                </div>

                <a
                    :href="props.publicPageUrl"
                    target="_blank"
                    rel="noreferrer"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold text-slate-700 transition-all hover:border-slate-300 hover:text-blue-700 dark:border-slate-700 dark:text-slate-300 dark:hover:text-blue-400"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >open_in_new</span
                    >
                    <span>{{ t('View public page') }}</span>
                </a>
            </div>

            <div
                v-if="!props.canSelectTemplate"
                class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200"
            >
                <span class="material-symbols-outlined text-[18px]">lock</span>
                <span>
                    {{
                        t(
                            'Only the owner or an admin on a plan that includes template selection can change this.',
                        )
                    }}
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <label
                    v-for="option in props.templates"
                    :key="option.value"
                    :class="[
                        'rounded-2xl border-2 p-4 transition-all',
                        templateForm.template === option.value
                            ? 'border-violet-600 bg-violet-50/60 ring-2 ring-violet-500/20 dark:border-violet-500 dark:bg-violet-950/30'
                            : 'border-slate-200 bg-slate-50/70 hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800/40 dark:hover:border-slate-600',
                        props.canSelectTemplate
                            ? 'cursor-pointer'
                            : 'cursor-not-allowed opacity-70',
                    ]"
                >
                    <input
                        v-model="templateForm.template"
                        type="radio"
                        name="public_template"
                        class="sr-only"
                        :value="option.value"
                        :disabled="
                            !props.canSelectTemplate || templateForm.processing
                        "
                    />
                    <div class="flex items-start justify-between gap-2">
                        <h3
                            class="text-sm font-bold text-slate-900 dark:text-slate-100"
                        >
                            {{ option.label }}
                        </h3>
                        <span
                            v-if="templateForm.template === option.value"
                            class="material-symbols-outlined text-[20px] font-bold text-violet-600 dark:text-violet-400"
                        >
                            check_circle
                        </span>
                    </div>
                    <p
                        class="mt-1.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400"
                    >
                        {{ option.description }}
                    </p>
                </label>
            </div>

            <p
                v-if="templateForm.errors.template"
                class="text-xs text-rose-600 dark:text-rose-400"
            >
                {{ templateForm.errors.template }}
            </p>

            <div
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs dark:border-slate-700 dark:bg-slate-800/60"
            >
                <div
                    class="flex items-center gap-2 text-slate-600 dark:text-slate-300"
                >
                    <span
                        class="material-symbols-outlined text-[18px] text-violet-600 dark:text-violet-400"
                        >info</span
                    >
                    <span>
                        {{ t('Active template:') }}
                        <strong>{{ activeTemplateLabel }}</strong>
                    </span>
                </div>
                <button
                    type="button"
                    :disabled="
                        !props.canSelectTemplate ||
                        templateForm.processing ||
                        templateForm.template === props.template
                    "
                    class="rounded-xl bg-[#1e40af] px-4 py-2 text-xs font-bold text-white transition-all hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                    @click="saveTemplate"
                >
                    {{
                        templateForm.processing
                            ? t('Saving...')
                            : t('Save template')
                    }}
                </button>
            </div>
        </div>

        <!-- Bahasa bawaan tenant (ADR-18, TBU B5) -->
        <div
            class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-xs transition-colors dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="border-b border-slate-100 pb-4 dark:border-slate-800">
                <div class="flex items-center gap-2.5">
                    <span
                        class="material-symbols-outlined text-[22px] text-sky-600 dark:text-sky-400"
                        >translate</span
                    >
                    <div>
                        <h2
                            class="text-base font-bold text-slate-900 dark:text-slate-100"
                        >
                            {{ t('Language') }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{
                                t(
                                    'Default language for this tenant. Members can override it in their account menu.',
                                )
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                v-if="!props.canUpdateLocale"
                class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200"
            >
                <span class="material-symbols-outlined text-[18px]">lock</span>
                <span>
                    {{ t('Only the owner or an admin can change this.') }}
                </span>
            </div>

            <div
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-3.5 dark:border-slate-700"
            >
                <label
                    for="tenant_locale"
                    class="text-xs font-semibold text-slate-600 dark:text-slate-300"
                >
                    {{ t('Language') }}
                </label>
                <select
                    id="tenant_locale"
                    v-model="localeForm.locale"
                    data-test="tenant-locale"
                    :disabled="!props.canUpdateLocale || localeForm.processing"
                    class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-900 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                >
                    <option
                        v-for="option in locales"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <button
                    type="button"
                    data-test="save-tenant-locale"
                    :disabled="
                        !props.canUpdateLocale ||
                        localeForm.processing ||
                        localeForm.locale === props.tenantLocale
                    "
                    class="rounded-xl bg-[#1e40af] px-4 py-2 text-xs font-bold text-white transition-all hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                    @click="saveLocale"
                >
                    {{ t('Save') }}
                </button>
            </div>
        </div>

        <!-- Jenis usaha: kosakata modul (TBU C3) -->
        <div
            class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-xs transition-colors dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="border-b border-slate-100 pb-4 dark:border-slate-800">
                <div class="flex items-center gap-2.5">
                    <span
                        class="material-symbols-outlined text-[22px] text-emerald-600 dark:text-emerald-400"
                        >storefront</span
                    >
                    <div>
                        <h2
                            class="text-base font-bold text-slate-900 dark:text-slate-100"
                        >
                            {{ t('Business type') }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{
                                t(
                                    'Choose the vocabulary this tenant uses across its menus.',
                                )
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                v-if="!props.canUpdateLocale"
                class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200"
            >
                <span class="material-symbols-outlined text-[18px]">lock</span>
                <span>
                    {{ t('Only the owner or an admin can change this.') }}
                </span>
            </div>

            <div
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-3.5 dark:border-slate-700"
            >
                <label
                    for="tenant_industry"
                    class="text-xs font-semibold text-slate-600 dark:text-slate-300"
                >
                    {{ t('Business type') }}
                </label>
                <select
                    id="tenant_industry"
                    v-model="industryForm.industry"
                    data-test="tenant-industry"
                    :disabled="
                        !props.canUpdateLocale || industryForm.processing
                    "
                    class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-xs font-medium text-slate-900 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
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
                    data-test="save-tenant-industry"
                    :disabled="
                        !props.canUpdateLocale ||
                        industryForm.processing ||
                        industryForm.industry === (page.props.industry ?? '')
                    "
                    class="rounded-xl bg-[#1e40af] px-4 py-2 text-xs font-bold text-white transition-all hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                    @click="saveIndustry"
                >
                    {{ t('Save') }}
                </button>
            </div>
        </div>

        <!-- Google Analytics (tenant's own GA4 property) -->
        <div
            class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-xs transition-colors dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="border-b border-slate-100 pb-4 dark:border-slate-800">
                <div class="flex items-center gap-2.5">
                    <span
                        class="material-symbols-outlined text-[22px] text-amber-600 dark:text-amber-400"
                        >monitoring</span
                    >
                    <div>
                        <h2
                            class="text-base font-bold text-slate-900 dark:text-slate-100"
                        >
                            Google Analytics
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{
                                t(
                                    'Connect this tenant public page (/p/:slug) to your own Google Analytics 4 property. Paste the Measurement ID (format G-XXXXXXXXXX); leave it empty to turn the tag off.',
                                    { slug: teamSlug || '{slug}' },
                                )
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                v-if="!props.canUseGoogleAnalytics"
                class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200"
            >
                <span class="material-symbols-outlined text-[18px]">lock</span>
                <span>
                    {{
                        t(
                            'Only the owner or an admin on a plan that includes this feature can set Google Analytics.',
                        )
                    }}
                </span>
            </div>

            <div class="space-y-2">
                <label
                    for="google_analytics_id"
                    class="text-xs font-bold text-slate-700 dark:text-slate-300"
                >
                    Measurement ID
                </label>
                <input
                    id="google_analytics_id"
                    v-model="analyticsForm.google_analytics_id"
                    type="text"
                    name="google_analytics_id"
                    placeholder="G-XXXXXXXXXX"
                    autocomplete="off"
                    spellcheck="false"
                    :disabled="
                        !props.canUseGoogleAnalytics || analyticsForm.processing
                    "
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 font-mono text-sm text-slate-900 transition-colors outline-none placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
                <p
                    v-if="analyticsForm.errors.google_analytics_id"
                    class="text-xs text-rose-600 dark:text-rose-400"
                >
                    {{ analyticsForm.errors.google_analytics_id }}
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{
                        t(
                            'The tag is only installed on this tenant public page, not in the internal dashboard — visitor stats never mix with staff activity. The ID is never used on another tenant page either. Use the Measurement ID (G-…), not a Google Tag ID (GT-…) or Google Ads (AW-…).',
                        )
                    }}
                </p>
            </div>

            <div
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs dark:border-slate-700 dark:bg-slate-800/60"
            >
                <div
                    class="flex items-center gap-2 text-slate-600 dark:text-slate-300"
                >
                    <span
                        class="material-symbols-outlined text-[18px] text-amber-600 dark:text-amber-400"
                        >info</span
                    >
                    <span>
                        {{ t('Status:') }}
                        <strong>{{
                            analyticsForm.google_analytics_id
                                ? t('Tag active')
                                : t('Not set yet')
                        }}</strong>
                    </span>
                </div>
                <button
                    type="button"
                    :disabled="
                        !props.canUseGoogleAnalytics ||
                        analyticsForm.processing ||
                        analyticsForm.google_analytics_id ===
                            props.googleAnalyticsId
                    "
                    class="rounded-xl bg-[#1e40af] px-4 py-2 text-xs font-bold text-white transition-all hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                    @click="saveGoogleAnalytics"
                >
                    {{
                        analyticsForm.processing
                            ? t('Saving...')
                            : t('Save Google Analytics')
                    }}
                </button>
            </div>

            <details
                class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300"
            >
                <summary
                    class="cursor-pointer font-bold text-slate-700 dark:text-slate-200"
                >
                    {{ t('How to get a Measurement ID') }}
                </summary>
                <ol class="mt-2 list-decimal space-y-1 pl-4">
                    <li>
                        {{ t('Open') }}
                        <a
                            href="https://analytics.google.com/"
                            target="_blank"
                            rel="noreferrer"
                            class="font-bold text-blue-600 hover:underline dark:text-blue-400"
                            >analytics.google.com</a
                        >
                        {{
                            t(
                                '(create an account and property if you do not have one).',
                            )
                        }}
                    </li>
                    <li>
                        {{
                            t(
                                'Create a Google Analytics 4 property, pick the Web platform, then fill in the tenant public website address.',
                            )
                        }}
                    </li>
                    <li>
                        {{
                            t(
                                'Open Admin → Data collection and modification → Data streams, click the web stream, then copy the Measurement ID that starts with G-.',
                            )
                        }}
                    </li>
                    <li>
                        {{
                            t(
                                'Paste it in the field above and click Save Google Analytics. Visits to the tenant public page are then recorded in that property.',
                            )
                        }}
                    </li>
                </ol>
                <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                    {{
                        t(
                            'Reports are read in the tenant Google Analytics dashboard. Standard reports can be delayed up to 24–48 hours; for a quick check use the Realtime or DebugView menu.',
                        )
                    }}
                </p>
            </details>
        </div>

        <!-- Account & RBAC -->
        <div
            class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-xs transition-colors dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="border-b border-slate-100 pb-4 dark:border-slate-800">
                <div class="flex items-center gap-2.5">
                    <span
                        class="material-symbols-outlined text-[22px] text-emerald-600 dark:text-emerald-400"
                        >badge</span
                    >
                    <div>
                        <h2
                            class="text-base font-bold text-slate-900 dark:text-slate-100"
                        >
                            {{ t('Account & access rights') }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ t('The user persona active in this session.') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#1e40af] text-lg font-bold text-white ring-2 ring-blue-500/30"
                >
                    {{ initials }}
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3
                            class="text-base font-bold text-slate-900 dark:text-slate-100"
                        >
                            {{ user?.name }}
                        </h3>
                        <span
                            class="rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-bold text-blue-800 uppercase dark:bg-blue-900/60 dark:text-blue-300"
                        >
                            {{ team?.roleLabel ?? t('No team') }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ user?.email }}
                    </p>
                    <p
                        class="mt-0.5 text-xs font-semibold text-slate-700 dark:text-slate-300"
                    >
                        {{
                            t('Job title: :title', {
                                title: user?.job_title ?? t('Not filled yet'),
                            })
                        }}
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{
                            t('Active team: :team', { team: team?.name ?? '-' })
                        }}
                    </p>
                </div>
            </div>

            <div
                class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 text-xs sm:grid-cols-2 lg:grid-cols-4 dark:border-slate-800"
            >
                <Link
                    :href="profileEdit()"
                    class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3.5 font-semibold text-slate-700 transition-colors hover:border-blue-200 hover:text-blue-700 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-200"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >person</span
                    >
                    <span>{{ t('Edit profile') }}</span>
                </Link>
                <Link
                    :href="securityEdit()"
                    class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3.5 font-semibold text-slate-700 transition-colors hover:border-blue-200 hover:text-blue-700 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-200"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >lock</span
                    >
                    <span>{{ t('Security & passkeys') }}</span>
                </Link>
                <Link
                    v-if="canManageTeam"
                    :href="teamIndex.url({ current_team: teamSlug })"
                    class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3.5 font-semibold text-slate-700 transition-colors hover:border-blue-200 hover:text-blue-700 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-200"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >group</span
                    >
                    <span>{{
                        t('Manage :member', {
                            member: t(terms.member ?? 'Team'),
                        })
                    }}</span>
                </Link>
                <Link
                    :href="whatsappEdit.url({ current_team: teamSlug })"
                    class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3.5 font-semibold text-slate-700 transition-colors hover:border-blue-200 hover:text-blue-700 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-200"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >chat</span
                    >
                    <span>WhatsApp</span>
                </Link>
                <Link
                    :href="billingShow.url({ current_team: teamSlug })"
                    class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3.5 font-semibold text-slate-700 transition-colors hover:border-blue-200 hover:text-blue-700 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-200"
                >
                    <span class="material-symbols-outlined text-[18px]"
                        >workspace_premium</span
                    >
                    <span>{{ t('My plan') }}</span>
                </Link>
            </div>
        </div>

        <!-- System status (replaces the template's Firestore panel) -->
        <div
            class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-xs transition-colors dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="border-b border-slate-100 pb-4 dark:border-slate-800">
                <div class="flex items-center gap-2.5">
                    <span
                        class="material-symbols-outlined text-[22px] text-indigo-600 dark:text-indigo-400"
                    >
                        cloud_done
                    </span>
                    <div>
                        <h2
                            class="text-base font-bold text-slate-900 dark:text-slate-100"
                        >
                            {{ t('System status') }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{
                                t(
                                    'The backend configuration this application is using.',
                                )
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2 lg:grid-cols-3"
            >
                <div
                    v-for="row in systemRows"
                    :key="row.label"
                    class="space-y-1 rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-700 dark:bg-slate-800/50"
                >
                    <span
                        class="text-[11px] font-bold text-slate-400 uppercase dark:text-slate-500"
                    >
                        {{ row.label }}
                    </span>
                    <div
                        class="flex items-center gap-2 font-semibold text-slate-800 dark:text-slate-200"
                    >
                        <span
                            class="h-2 w-2 rounded-full bg-emerald-500"
                        ></span>
                        <span class="capitalize">{{ row.value }}</span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        {{ row.detail }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
