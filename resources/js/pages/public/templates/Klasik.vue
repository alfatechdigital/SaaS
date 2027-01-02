<script setup lang="ts">
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import {
    ArrowRight,
    Building2,
    CheckCircle2,
    ChevronDown,
    ExternalLink,
    Layers,
    Mail,
    MapPin,
    Menu,
    MessageCircle,
    Moon,
    Package,
    Palette,
    Phone,
    Send,
    Sparkles,
    Sun,
    X,
} from 'lucide-vue-next';
import type { Component } from 'vue';
import { useAppearance } from '@/composables/useAppearance';
import { trackEvent } from '@/lib/analytics';
import { store as contactStore } from '@/routes/public/contact';
import { useTranslations } from '@/composables/useTranslations';
import type { CompanyProfile, PortfolioItem } from '@/types';

/**
 * "Klasik": the default public layout for any organisation.
 *
 * Every section is driven by the tenant's own profile/portfolio data, so it
 * works for a shop, school, clinic, community, or company without inheriting
 * another industry's copy. Sections without data stay invisible instead of
 * showing fabricated content.
 */
const props = defineProps<{
    team: { name: string; slug: string };
    profile: CompanyProfile | null;
    portfolio: PortfolioItem[];
}>();

const { updateAppearance } = useAppearance();
const { t } = useTranslations();

const form = useForm({
    name: '',
    contact: '',
    message: '',
});

const submitted = ref(false);
const selectedCategory = ref('all');
const selectedPortfolio = ref<PortfolioItem | null>(null);
const openFaqIndex = ref<number | null>(0);
const mobileNavOpen = ref(false);

const companyName = computed(
    () => props.profile?.companyName || props.team.name,
);
const tagline = computed(
    () =>
        props.profile?.description ||
        t('Official profile of :name: services, work and contact details.', {
            name: companyName.value,
        }),
);
const aboutText = computed(() => props.profile?.about ?? '');
const services = computed(() => props.profile?.services ?? []);
const products = computed(() => props.profile?.products ?? []);
const faqList = computed(() => props.profile?.faq ?? []);

const email = computed(() => props.profile?.email ?? '');
const phone = computed(() => props.profile?.phone ?? '');
const address = computed(() => props.profile?.address ?? '');
const contactPerson = computed(() => props.profile?.contact ?? '');

const socialLinks = computed(() =>
    [
        { label: t('Website'), href: props.profile?.socialLinks?.website },
        { label: 'Instagram', href: props.profile?.socialLinks?.instagram },
        { label: 'LinkedIn', href: props.profile?.socialLinks?.linkedin },
        { label: 'GitHub', href: props.profile?.socialLinks?.github },
    ].filter((link): link is { label: string; href: string } => !!link.href),
);

const whatsappLink = computed(() => {
    const digits = phone.value.replace(/[^0-9]/g, '');

    return digits ? `https://wa.me/${digits}` : null;
});

const navLinks = computed(() =>
    [
        { href: '#tentang', label: t('About'), show: aboutText.value !== '' },
        {
            href: '#layanan',
            label: t('Services'),
            show: services.value.length > 0,
        },
        {
            href: '#produk',
            label: t('Product'),
            show: products.value.length > 0,
        },
        {
            href: '#portofolio',
            label: t('Portfolio'),
            show: props.portfolio.length > 0,
        },
        { href: '#faq', label: t('FAQ'), show: faqList.value.length > 0 },
        { href: '#kontak', label: t('Contact'), show: true },
    ].filter((link) => link.show),
);

const highlights = computed(() => {
    const items: string[] = [];

    if (services.value.length > 0) {
        items.push(`${services.value.length} layanan tersedia`);
    }

    if (products.value.length > 0) {
        items.push(`${products.value.length} produk unggulan`);
    }

    if (props.portfolio.length > 0) {
        items.push(`${props.portfolio.length} karya & proyek`);
    }

    if (address.value !== '') {
        items.push(address.value);
    }

    return items.length > 0
        ? items.slice(0, 4)
        : [t('Official profile'), t('Trusted service'), t('Direct contact')];
});

const categories = computed(() => [
    'all',
    ...Array.from(
        new Set(
            props.portfolio
                .map((item) => item.category)
                .filter((category): category is string => !!category),
        ),
    ),
]);

const filteredPortfolio = computed(() => {
    if (selectedCategory.value === 'all') {
        return props.portfolio;
    }

    const wanted = selectedCategory.value.toLowerCase();

    return props.portfolio.filter((item) =>
        (item.category ?? '').toLowerCase().includes(wanted),
    );
});

const serviceIcons: Record<string, Component> = {
    smartphone: Sparkles,
    cloud: Layers,
    palette: Palette,
    cpu: Sparkles,
    layers: Layers,
    database: Layers,
    code: Layers,
};

function serviceIcon(name: string): Component {
    return serviceIcons[name] ?? Sparkles;
}

function submitContact(): void {
    form.post(contactStore.url({ team: props.team.slug }), {
        preserveScroll: true,
        onSuccess: () => {
            submitted.value = true;
            trackEvent('generate_lead');
            form.reset();
        },
    });
}

function resetContactForm(): void {
    submitted.value = false;
    form.clearErrors();
}

function toggleTheme(): void {
    // Read the applied theme from the DOM so this stays SSR-safe (ADR-19).
    const isDark = document.documentElement.classList.contains('dark');

    updateAppearance(isDark ? 'light' : 'dark');
}
</script>

<template>
    <div
        class="flex min-h-screen flex-col bg-white font-sans text-slate-900 selection:bg-blue-600 selection:text-white dark:bg-slate-950 dark:text-slate-100"
    >
        <!-- Top information bar -->
        <div
            v-if="email || address"
            class="border-b border-slate-800 bg-slate-900 px-4 py-2 text-xs text-slate-300"
        >
            <div
                class="mx-auto flex max-w-7xl items-center justify-between gap-4"
            >
                <span class="truncate font-medium text-slate-200">
                    {{ companyName }}
                </span>
                <div
                    class="hidden items-center gap-4 text-[11px] text-slate-400 sm:flex"
                >
                    <span v-if="address" class="truncate">{{ address }}</span>
                    <span v-if="address && email">&bull;</span>
                    <a
                        v-if="email"
                        :href="`mailto:${email}`"
                        class="transition-colors hover:text-white"
                    >
                        {{ email }}
                    </a>
                </div>
            </div>
        </div>

        <header
            class="sticky top-0 z-40 border-b border-slate-100 bg-white/95 shadow-xs backdrop-blur-md transition-all dark:border-slate-800 dark:bg-slate-950/95"
        >
            <div
                class="mx-auto flex h-20 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8"
            >
                <a href="#beranda" class="flex min-w-0 items-center gap-3">
                    <span
                        class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-gradient-to-tr from-blue-700 to-indigo-600 text-white shadow-md shadow-blue-700/20"
                    >
                        <Building2 class="h-5 w-5" />
                    </span>
                    <span class="min-w-0">
                        <span
                            class="block truncate text-base font-extrabold tracking-tight text-slate-900 dark:text-slate-100"
                        >
                            {{ companyName }}
                        </span>
                        <span
                            class="block max-w-56 truncate text-[10px] font-medium tracking-wider text-slate-500 uppercase sm:max-w-xs dark:text-slate-400"
                        >
                            {{ tagline }}
                        </span>
                    </span>
                </a>

                <nav
                    class="hidden items-center gap-6 text-xs font-semibold text-slate-600 md:flex dark:text-slate-300"
                >
                    <a
                        v-for="link in navLinks"
                        :key="link.href"
                        :href="link.href"
                        class="transition-colors hover:text-blue-600 dark:hover:text-blue-400"
                    >
                        {{ link.label }}
                    </a>
                </nav>

                <div class="flex items-center gap-2 sm:gap-3">
                    <button
                        type="button"
                        :aria-label="t('Toggle appearance')"
                        class="flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 p-2 text-xs font-semibold text-slate-700 transition-all hover:border-slate-300 hover:text-blue-600 sm:px-3 sm:py-2 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-slate-700 dark:hover:text-blue-400"
                        @click="toggleTheme"
                    >
                        <span class="dark:hidden">
                            <Moon class="h-4 w-4 text-slate-600" />
                        </span>
                        <span class="hidden dark:inline">
                            <Sun class="h-4 w-4 text-amber-400" />
                        </span>
                        <span class="hidden sm:inline dark:hidden">{{
                            t('Dark')
                        }}</span>
                        <span class="hidden dark:sm:inline">{{
                            t('Light')
                        }}</span>
                    </button>

                    <a
                        href="#kontak"
                        class="hidden items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-xs transition-all hover:bg-blue-700 hover:shadow-md sm:inline-flex"
                    >
                        <span>{{ t('Contact us') }}</span>
                        <ArrowRight class="h-3.5 w-3.5" />
                    </a>

                    <a
                        href="/login"
                        class="hidden rounded-xl bg-slate-900 px-3 py-2 text-xs font-bold text-white shadow-xs transition-all hover:bg-slate-800 sm:inline-flex dark:bg-slate-800 dark:hover:bg-slate-700"
                    >
                        {{ t('Log in') }}
                    </a>

                    <button
                        type="button"
                        :aria-label="t('Open menu')"
                        class="rounded-lg p-2 text-slate-700 hover:bg-slate-100 md:hidden dark:text-slate-200 dark:hover:bg-slate-800"
                        @click="mobileNavOpen = !mobileNavOpen"
                    >
                        <X v-if="mobileNavOpen" class="h-6 w-6" />
                        <Menu v-else class="h-6 w-6" />
                    </button>
                </div>
            </div>

            <div
                v-if="mobileNavOpen"
                class="space-y-2 border-b border-slate-200 bg-white px-4 py-4 md:hidden dark:border-slate-800 dark:bg-slate-950"
            >
                <a
                    v-for="link in navLinks"
                    :key="link.href"
                    :href="link.href"
                    class="block py-1.5 text-sm font-semibold text-slate-700 dark:text-slate-300"
                    @click="mobileNavOpen = false"
                >
                    {{ link.label }}
                </a>
                <a
                    href="/login"
                    class="mt-2 block rounded-xl bg-slate-900 px-4 py-2.5 text-center text-sm font-bold text-white dark:bg-slate-800"
                >
                    {{ t('Log in') }}
                </a>
            </div>
        </header>

        <main class="flex-1">
            <!-- Hero -->
            <section
                id="beranda"
                class="relative overflow-hidden border-b border-slate-100 bg-gradient-to-b from-slate-50 via-white to-slate-50/50 py-16 sm:py-24 dark:border-slate-800 dark:from-slate-900 dark:via-slate-950 dark:to-slate-950"
            >
                <div
                    class="pointer-events-none absolute top-0 right-0 -mt-20 -mr-20 h-96 w-96 rounded-full bg-blue-100/60 blur-3xl dark:bg-blue-950/40"
                ></div>
                <div
                    class="pointer-events-none absolute bottom-0 left-0 -mb-20 -ml-20 h-80 w-80 rounded-full bg-indigo-100/50 blur-3xl dark:bg-indigo-950/40"
                ></div>

                <div
                    class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"
                >
                    <div class="max-w-3xl space-y-6">
                        <div
                            class="inline-flex items-center gap-2 rounded-full border border-blue-200/60 bg-blue-50 px-3.5 py-1.5 text-xs font-bold text-blue-700 dark:border-blue-900 dark:bg-blue-950/60 dark:text-blue-300"
                        >
                            <Sparkles
                                class="h-3.5 w-3.5 text-blue-600 dark:text-blue-400"
                            />
                            <span>{{ t('Official profile') }}</span>
                        </div>

                        <h1
                            class="text-3xl leading-[1.15] font-black tracking-tight text-slate-900 sm:text-5xl dark:text-slate-100"
                        >
                            {{ companyName }}
                        </h1>

                        <p
                            class="max-w-2xl text-sm leading-relaxed text-slate-600 sm:text-base dark:text-slate-300"
                        >
                            {{ tagline }}
                        </p>

                        <p
                            v-if="aboutText"
                            class="line-clamp-3 max-w-2xl text-sm leading-relaxed text-slate-500 sm:text-base dark:text-slate-400"
                        >
                            {{ aboutText }}
                        </p>

                        <div
                            class="grid grid-cols-1 gap-2.5 pt-2 sm:grid-cols-2"
                        >
                            <div
                                v-for="highlight in highlights"
                                :key="highlight"
                                class="flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300"
                            >
                                <CheckCircle2
                                    class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400"
                                />
                                <span class="line-clamp-1">{{
                                    highlight
                                }}</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 pt-4">
                            <a
                                href="#kontak"
                                class="flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3.5 text-xs font-bold text-white shadow-md shadow-blue-600/20 transition-all hover:bg-blue-700 hover:shadow-lg sm:text-sm"
                            >
                                <span>{{ t('Send message') }}</span>
                                <ArrowRight class="h-4 w-4" />
                            </a>
                            <a
                                v-if="props.portfolio.length > 0"
                                href="#portofolio"
                                class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-3.5 text-xs font-bold text-slate-700 shadow-xs transition-all hover:bg-slate-50 sm:text-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                <span>{{ t('View portfolio') }}</span>
                            </a>
                            <a
                                v-else-if="services.length > 0"
                                href="#layanan"
                                class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-3.5 text-xs font-bold text-slate-700 shadow-xs transition-all hover:bg-slate-50 sm:text-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                <span>{{ t('View services') }}</span>
                            </a>
                        </div>

                        <div
                            class="flex flex-wrap items-center gap-x-5 gap-y-2 pt-2 text-xs text-slate-500 dark:text-slate-400"
                        >
                            <a
                                v-if="email"
                                :href="`mailto:${email}`"
                                class="inline-flex items-center gap-1.5 hover:text-blue-600 dark:hover:text-blue-400"
                            >
                                <Mail class="h-3.5 w-3.5" /> {{ email }}
                            </a>
                            <a
                                v-if="phone"
                                :href="`tel:${phone}`"
                                class="inline-flex items-center gap-1.5 hover:text-blue-600 dark:hover:text-blue-400"
                            >
                                <Phone class="h-3.5 w-3.5" /> {{ phone }}
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            <!-- About -->
            <section
                v-if="aboutText"
                id="tentang"
                class="border-b border-slate-100 py-16 sm:py-20 dark:border-slate-800"
            >
                <div
                    class="mx-auto grid max-w-7xl grid-cols-1 gap-10 px-4 sm:px-6 lg:grid-cols-12 lg:px-8"
                >
                    <div class="space-y-4 lg:col-span-7">
                        <p
                            class="text-xs font-bold tracking-[0.2em] text-blue-600 uppercase dark:text-blue-400"
                        >
                            {{ t('About') }}
                        </p>
                        <h2
                            class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100"
                        >
                            Mengenal {{ companyName }}
                        </h2>
                        <p
                            class="text-sm leading-relaxed whitespace-pre-line text-slate-600 sm:text-base dark:text-slate-300"
                        >
                            {{ aboutText }}
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-3 lg:col-span-5">
                        <div
                            v-if="services.length > 0"
                            class="rounded-2xl border border-slate-100 bg-slate-50 p-5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300"
                            >
                                <Layers class="h-4 w-4" />
                            </div>
                            <p
                                class="mt-3 text-2xl font-black text-slate-900 dark:text-slate-100"
                            >
                                {{ services.length }}
                            </p>
                            <p
                                class="text-xs text-slate-500 dark:text-slate-400"
                            >
                                {{ t('Services') }}
                            </p>
                        </div>
                        <div
                            v-if="products.length > 0"
                            class="rounded-2xl border border-slate-100 bg-slate-50 p-5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300"
                            >
                                <Package class="h-4 w-4" />
                            </div>
                            <p
                                class="mt-3 text-2xl font-black text-slate-900 dark:text-slate-100"
                            >
                                {{ products.length }}
                            </p>
                            <p
                                class="text-xs text-slate-500 dark:text-slate-400"
                            >
                                {{ t('Product') }}
                            </p>
                        </div>
                        <div
                            v-if="props.portfolio.length > 0"
                            class="rounded-2xl border border-slate-100 bg-slate-50 p-5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300"
                            >
                                <Sparkles class="h-4 w-4" />
                            </div>
                            <p
                                class="mt-3 text-2xl font-black text-slate-900 dark:text-slate-100"
                            >
                                {{ props.portfolio.length }}
                            </p>
                            <p
                                class="text-xs text-slate-500 dark:text-slate-400"
                            >
                                {{ t('Work showcase') }}
                            </p>
                        </div>
                        <div
                            v-if="faqList.length > 0"
                            class="rounded-2xl border border-slate-100 bg-slate-50 p-5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300"
                            >
                                <MessageCircle class="h-4 w-4" />
                            </div>
                            <p
                                class="mt-3 text-2xl font-black text-slate-900 dark:text-slate-100"
                            >
                                {{ faqList.length }}
                            </p>
                            <p
                                class="text-xs text-slate-500 dark:text-slate-400"
                            >
                                {{ t('FAQ') }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Services -->
            <section
                v-if="services.length > 0"
                id="layanan"
                class="border-b border-slate-100 py-16 sm:py-20 dark:border-slate-800"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="max-w-2xl">
                        <p
                            class="text-xs font-bold tracking-[0.2em] text-blue-600 uppercase dark:text-blue-400"
                        >
                            {{ t('Services') }}
                        </p>
                        <h2
                            class="mt-2 text-2xl font-black tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100"
                        >
                            {{ t('What we offer') }}
                        </h2>
                        <p
                            class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-400"
                        >
                            {{ t('Services you can tailor to your needs.') }}
                        </p>
                    </div>

                    <div
                        class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <div
                            v-for="service in services"
                            :key="service.id"
                            class="group rounded-2xl border border-slate-100 bg-white p-6 shadow-xs transition-all hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-blue-900"
                        >
                            <div
                                class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700 transition-colors group-hover:bg-blue-600 group-hover:text-white dark:bg-blue-950/60 dark:text-blue-300"
                            >
                                <component
                                    :is="serviceIcon(service.icon)"
                                    class="h-5 w-5"
                                />
                            </div>
                            <h3
                                class="mt-4 text-base font-bold text-slate-900 dark:text-slate-100"
                            >
                                {{ service.name }}
                            </h3>
                            <p
                                class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400"
                            >
                                {{ service.desc }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Products -->
            <section
                v-if="products.length > 0"
                id="produk"
                class="border-b border-slate-100 bg-slate-50/60 py-16 sm:py-20 dark:border-slate-800 dark:bg-slate-900/40"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="max-w-2xl">
                        <p
                            class="text-xs font-bold tracking-[0.2em] text-blue-600 uppercase dark:text-blue-400"
                        >
                            {{ t('Product') }}
                        </p>
                        <h2
                            class="mt-2 text-2xl font-black tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100"
                        >
                            {{ t('Products & offers') }}
                        </h2>
                    </div>

                    <div
                        class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <div
                            v-for="product in products"
                            :key="product.id"
                            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300"
                            >
                                <Package class="h-5 w-5" />
                            </div>
                            <h3
                                class="mt-4 text-base font-bold text-slate-900 dark:text-slate-100"
                            >
                                {{ product.name }}
                            </h3>
                            <p
                                class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400"
                            >
                                {{ product.desc }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Portfolio -->
            <section
                v-if="props.portfolio.length > 0"
                id="portofolio"
                class="border-b border-slate-100 py-16 sm:py-20 dark:border-slate-800"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div
                        class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between"
                    >
                        <div class="max-w-2xl">
                            <p
                                class="text-xs font-bold tracking-[0.2em] text-blue-600 uppercase dark:text-blue-400"
                            >
                                {{ t('Portfolio') }}
                            </p>
                            <h2
                                class="mt-2 text-2xl font-black tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100"
                            >
                                {{ t('Work & projects') }}
                            </h2>
                        </div>

                        <div
                            v-if="categories.length > 2"
                            class="flex flex-wrap gap-2"
                        >
                            <button
                                v-for="category in categories"
                                :key="category"
                                type="button"
                                class="rounded-full px-3.5 py-1.5 text-xs font-bold transition-colors"
                                :class="
                                    selectedCategory === category
                                        ? 'bg-blue-600 text-white'
                                        : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'
                                "
                                @click="selectedCategory = category"
                            >
                                {{ category === 'all' ? 'Semua' : category }}
                            </button>
                        </div>
                    </div>

                    <div
                        class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <article
                            v-for="item in filteredPortfolio"
                            :key="item.id"
                            class="group overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-xs transition-all hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="relative aspect-[16/10] overflow-hidden bg-gradient-to-br from-slate-100 to-slate-200 dark:from-slate-800 dark:to-slate-900"
                            >
                                <img
                                    v-if="item.imageUrl"
                                    :src="item.imageUrl"
                                    :alt="item.title"
                                    class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center text-slate-400 dark:text-slate-600"
                                >
                                    <Building2 class="h-10 w-10" />
                                </div>
                                <span
                                    v-if="item.category"
                                    class="absolute top-3 left-3 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-bold text-slate-700 shadow-xs backdrop-blur dark:bg-slate-900/90 dark:text-slate-200"
                                >
                                    {{ item.category }}
                                </span>
                            </div>
                            <div class="p-5">
                                <p
                                    v-if="item.client"
                                    class="text-[11px] font-bold tracking-wide text-blue-600 uppercase dark:text-blue-400"
                                >
                                    {{ item.client }}
                                </p>
                                <h3
                                    class="mt-1 text-base font-bold text-slate-900 dark:text-slate-100"
                                >
                                    {{ item.title }}
                                </h3>
                                <p
                                    v-if="item.description"
                                    class="mt-2 line-clamp-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400"
                                >
                                    {{ item.description }}
                                </p>
                                <div
                                    v-if="item.technologies.length > 0"
                                    class="mt-3 flex flex-wrap gap-1.5"
                                >
                                    <span
                                        v-for="tag in item.technologies.slice(
                                            0,
                                            4,
                                        )"
                                        :key="tag"
                                        class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                    >
                                        {{ tag }}
                                    </span>
                                </div>
                                <div class="mt-4 flex items-center gap-3">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-700 hover:underline dark:text-blue-400"
                                        @click="selectedPortfolio = item"
                                    >
                                        {{ t('View detail') }}
                                        <ArrowRight class="h-3.5 w-3.5" />
                                    </button>
                                    <a
                                        v-if="item.projectUrl"
                                        :href="item.projectUrl"
                                        target="_blank"
                                        rel="noreferrer"
                                        class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200"
                                    >
                                        {{ t('Visit') }}
                                        <ExternalLink class="h-3.5 w-3.5" />
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>

                    <p
                        v-if="filteredPortfolio.length === 0"
                        class="mt-10 rounded-2xl border border-dashed border-slate-200 p-8 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400"
                    >
                        {{ t('No work in this category yet.') }}
                    </p>
                </div>
            </section>

            <!-- FAQ -->
            <section
                v-if="faqList.length > 0"
                id="faq"
                class="border-b border-slate-100 py-16 sm:py-20 dark:border-slate-800"
            >
                <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                    <div class="text-center">
                        <p
                            class="text-xs font-bold tracking-[0.2em] text-blue-600 uppercase dark:text-blue-400"
                        >
                            {{ t('FAQ') }}
                        </p>
                        <h2
                            class="mt-2 text-2xl font-black tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100"
                        >
                            {{ t('Frequently asked questions') }}
                        </h2>
                    </div>

                    <div class="mt-10 space-y-3">
                        <div
                            v-for="(item, index) in faqList"
                            :key="index"
                            class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
                        >
                            <button
                                type="button"
                                class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left"
                                @click="
                                    openFaqIndex =
                                        openFaqIndex === index ? null : index
                                "
                            >
                                <span
                                    class="text-sm font-bold text-slate-900 dark:text-slate-100"
                                >
                                    {{ item.question }}
                                </span>
                                <ChevronDown
                                    class="h-4 w-4 flex-shrink-0 text-slate-400 transition-transform"
                                    :class="
                                        openFaqIndex === index
                                            ? 'rotate-180'
                                            : ''
                                    "
                                />
                            </button>
                            <div
                                v-if="openFaqIndex === index"
                                class="border-t border-slate-100 px-5 py-4 text-sm leading-relaxed text-slate-600 dark:border-slate-800 dark:text-slate-400"
                            >
                                {{ item.answer }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Contact -->
            <section id="kontak" class="py-16 sm:py-20">
                <div
                    class="mx-auto grid max-w-7xl grid-cols-1 gap-10 px-4 sm:px-6 lg:grid-cols-12 lg:px-8"
                >
                    <div class="space-y-5 lg:col-span-5">
                        <div>
                            <p
                                class="text-xs font-bold tracking-[0.2em] text-blue-600 uppercase dark:text-blue-400"
                            >
                                {{ t('Contact') }}
                            </p>
                            <h2
                                class="mt-2 text-2xl font-black tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100"
                            >
                                {{ t('Contact us') }}
                            </h2>
                            <p
                                class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-400"
                            >
                                {{
                                    t(
                                        'Ask us anything. We will reply to the contact you leave.',
                                    )
                                }}
                            </p>
                        </div>

                        <ul class="space-y-3 text-sm">
                            <li
                                v-if="contactPerson"
                                class="flex items-start gap-3 text-slate-700 dark:text-slate-300"
                            >
                                <span
                                    class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300"
                                >
                                    <Building2 class="h-4 w-4" />
                                </span>
                                <span>
                                    <span
                                        class="block text-[11px] font-bold tracking-wide text-slate-400 uppercase"
                                        >{{ t('Point of contact') }}</span
                                    >
                                    {{ contactPerson }}
                                </span>
                            </li>
                            <li
                                v-if="email"
                                class="flex items-start gap-3 text-slate-700 dark:text-slate-300"
                            >
                                <span
                                    class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300"
                                >
                                    <Mail class="h-4 w-4" />
                                </span>
                                <a
                                    :href="`mailto:${email}`"
                                    class="hover:text-blue-600 dark:hover:text-blue-400"
                                >
                                    {{ email }}
                                </a>
                            </li>
                            <li
                                v-if="phone"
                                class="flex items-start gap-3 text-slate-700 dark:text-slate-300"
                            >
                                <span
                                    class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300"
                                >
                                    <Phone class="h-4 w-4" />
                                </span>
                                <a
                                    :href="`tel:${phone}`"
                                    class="hover:text-blue-600 dark:hover:text-blue-400"
                                >
                                    {{ phone }}
                                </a>
                            </li>
                            <li
                                v-if="address"
                                class="flex items-start gap-3 text-slate-700 dark:text-slate-300"
                            >
                                <span
                                    class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300"
                                >
                                    <MapPin class="h-4 w-4" />
                                </span>
                                <span>{{ address }}</span>
                            </li>
                        </ul>

                        <div class="flex flex-wrap items-center gap-2">
                            <a
                                v-if="whatsappLink"
                                :href="whatsappLink"
                                target="_blank"
                                rel="noreferrer"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-emerald-700"
                            >
                                <MessageCircle class="h-4 w-4" />
                                {{ t('Chat on WhatsApp') }}
                            </a>
                            <a
                                v-for="social in socialLinks"
                                :key="social.label"
                                :href="social.href"
                                target="_blank"
                                rel="noreferrer"
                                class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:border-blue-200 hover:text-blue-700 dark:border-slate-700 dark:text-slate-300 dark:hover:border-blue-900 dark:hover:text-blue-400"
                            >
                                {{ social.label }}
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-7">
                        <div
                            class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                v-if="submitted"
                                class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 text-center dark:border-emerald-900 dark:bg-emerald-950/40"
                            >
                                <CheckCircle2
                                    class="mx-auto h-8 w-8 text-emerald-600 dark:text-emerald-400"
                                />
                                <h3
                                    class="mt-3 text-base font-bold text-emerald-900 dark:text-emerald-200"
                                >
                                    {{ t('Message sent') }}
                                </h3>
                                <p
                                    class="mt-1 text-sm text-emerald-800/80 dark:text-emerald-300/80"
                                >
                                    {{
                                        t(
                                            'Thanks, we will contact you at the details you gave.',
                                        )
                                    }}
                                </p>
                                <button
                                    type="button"
                                    class="mt-4 rounded-xl border border-emerald-300 px-4 py-2 text-xs font-bold text-emerald-800 hover:bg-emerald-100 dark:border-emerald-800 dark:text-emerald-200 dark:hover:bg-emerald-950"
                                    @click="resetContactForm"
                                >
                                    {{ t('Send another message') }}
                                </button>
                            </div>

                            <form
                                v-else
                                class="space-y-4"
                                @submit.prevent="submitContact"
                            >
                                <div
                                    class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                                >
                                    <div>
                                        <label
                                            for="contact-name"
                                            class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300"
                                        >
                                            {{ t('Name') }}
                                        </label>
                                        <input
                                            id="contact-name"
                                            v-model="form.name"
                                            type="text"
                                            required
                                            class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 focus:ring-2 focus:ring-blue-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                            :placeholder="t('Your name')"
                                        />
                                        <p
                                            v-if="form.errors.name"
                                            class="mt-1 text-xs text-rose-600"
                                        >
                                            {{ form.errors.name }}
                                        </p>
                                    </div>
                                    <div>
                                        <label
                                            for="contact-info"
                                            class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300"
                                        >
                                            {{ t('Email or phone') }}
                                        </label>
                                        <input
                                            id="contact-info"
                                            v-model="form.contact"
                                            type="text"
                                            required
                                            class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 focus:ring-2 focus:ring-blue-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                            :placeholder="
                                                t('email@example.com / 0812...')
                                            "
                                        />
                                        <p
                                            v-if="form.errors.contact"
                                            class="mt-1 text-xs text-rose-600"
                                        >
                                            {{ form.errors.contact }}
                                        </p>
                                    </div>
                                </div>

                                <div>
                                    <label
                                        for="contact-message"
                                        class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300"
                                    >
                                        {{ t('Message') }}
                                    </label>
                                    <textarea
                                        id="contact-message"
                                        v-model="form.message"
                                        required
                                        rows="5"
                                        class="w-full rounded-xl border border-slate-200 bg-white p-3.5 text-sm leading-relaxed text-slate-900 focus:ring-2 focus:ring-blue-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                        :placeholder="
                                            t(
                                                'Write your question or requirement...',
                                            )
                                        "
                                    ></textarea>
                                    <p
                                        v-if="form.errors.message"
                                        class="mt-1 text-xs text-rose-600"
                                    >
                                        {{ form.errors.message }}
                                    </p>
                                </div>

                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3.5 text-sm font-bold text-white shadow-md shadow-blue-600/20 transition-all hover:bg-blue-700 disabled:opacity-60 sm:w-auto"
                                >
                                    <Send class="h-4 w-4" />
                                    {{
                                        form.processing
                                            ? 'Mengirim...'
                                            : t('Send message')
                                    }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer
            class="border-t border-slate-100 bg-slate-50 py-10 dark:border-slate-800 dark:bg-slate-900/60"
        >
            <div
                class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 text-center sm:flex-row sm:px-6 sm:text-left lg:px-8"
            >
                <div>
                    <p
                        class="text-sm font-bold text-slate-900 dark:text-slate-100"
                    >
                        {{ companyName }}
                    </p>
                    <p
                        class="mt-1 max-w-md text-xs text-slate-500 dark:text-slate-400"
                    >
                        {{ tagline }}
                    </p>
                </div>
                <div
                    class="flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-xs text-slate-500 dark:text-slate-400"
                >
                    <a
                        v-for="link in navLinks"
                        :key="link.href"
                        :href="link.href"
                        class="hover:text-blue-600 dark:hover:text-blue-400"
                    >
                        {{ link.label }}
                    </a>
                    <a
                        href="/login"
                        class="hover:text-blue-600 dark:hover:text-blue-400"
                    >
                        {{ t('Admin login') }}
                    </a>
                </div>
            </div>
            <p
                class="mx-auto mt-6 max-w-7xl px-4 text-center text-[11px] text-slate-400 sm:px-6 sm:text-left lg:px-8 dark:text-slate-500"
            >
                &copy; {{ new Date().getFullYear() }} {{ companyName }}. Semua
                hak dilindungi.
            </p>
        </footer>

        <!-- Portfolio detail modal -->
        <div
            v-if="selectedPortfolio"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
            @click.self="selectedPortfolio = null"
        >
            <div
                class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl dark:bg-slate-900"
            >
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p
                            v-if="selectedPortfolio.category"
                            class="text-[11px] font-bold tracking-wide text-blue-600 uppercase dark:text-blue-400"
                        >
                            {{ selectedPortfolio.category }}
                        </p>
                        <h3
                            class="mt-1 text-xl font-black text-slate-900 dark:text-slate-100"
                        >
                            {{ selectedPortfolio.title }}
                        </h3>
                        <p
                            v-if="selectedPortfolio.client"
                            class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                        >
                            {{ selectedPortfolio.client }}
                        </p>
                    </div>
                    <button
                        type="button"
                        :aria-label="t('Close')"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                        @click="selectedPortfolio = null"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <img
                    v-if="selectedPortfolio.imageUrl"
                    :src="selectedPortfolio.imageUrl"
                    :alt="selectedPortfolio.title"
                    class="mt-4 aspect-video w-full rounded-2xl object-cover"
                />

                <p
                    v-if="selectedPortfolio.description"
                    class="mt-4 text-sm leading-relaxed whitespace-pre-line text-slate-600 dark:text-slate-300"
                >
                    {{ selectedPortfolio.description }}
                </p>

                <div
                    v-if="selectedPortfolio.technologies.length > 0"
                    class="mt-4 flex flex-wrap gap-1.5"
                >
                    <span
                        v-for="tag in selectedPortfolio.technologies"
                        :key="tag"
                        class="rounded-md bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                    >
                        {{ tag }}
                    </span>
                </div>

                <div class="mt-6 flex flex-wrap gap-2">
                    <a
                        v-if="selectedPortfolio.projectUrl"
                        :href="selectedPortfolio.projectUrl"
                        target="_blank"
                        rel="noreferrer"
                        class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-blue-700"
                    >
                        {{ t('Visit project') }}
                        <ExternalLink class="h-3.5 w-3.5" />
                    </a>
                    <button
                        type="button"
                        class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        @click="selectedPortfolio = null"
                    >
                        {{ t('Close') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
