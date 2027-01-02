<script setup lang="ts">
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import {
    ArrowRight,
    ChevronDown,
    ExternalLink,
    Mail,
    MapPin,
    MessageSquare,
    Phone,
    Send,
    Sparkles,
} from 'lucide-vue-next';
import { trackEvent } from '@/lib/analytics';
import { store as contactStore } from '@/routes/public/contact';
import { useTranslations } from '@/composables/useTranslations';
import type { CompanyProfile, PortfolioItem } from '@/types';

/**
 * "Modern": a clean, airy layout for any organisation.
 *
 * Same data contract as Klasik — profile, services, portfolio, FAQ, contact — with
 * a different rhythm: no dark header, large type, and content-first sections.
 * Choosing a template never changes what the tenant has stored.
 */
const props = defineProps<{
    team: { name: string; slug: string };
    profile: CompanyProfile | null;
    portfolio: PortfolioItem[];
}>();

const { t } = useTranslations();

const form = useForm({
    name: '',
    contact: '',
    message: '',
});

const submitted = ref(false);
const openFaq = ref<number | null>(0);

const companyName = computed(
    () => props.profile?.companyName || props.team.name,
);

const tagline = computed(
    () =>
        props.profile?.description ||
        t('Our profile, services and work on one page.'),
);

const aboutText = computed(() => props.profile?.about ?? '');
const services = computed(() => props.profile?.services ?? []);
const faqList = computed(() => props.profile?.faq ?? []);

const whatsappLink = computed(() => {
    const digits = (props.profile?.phone ?? '').replace(/[^0-9]/g, '');

    return digits === '' ? null : `https://wa.me/${digits}`;
});

const socialLinks = computed(() =>
    [
        { label: t('Website'), href: props.profile?.socialLinks?.website },
        { label: 'Instagram', href: props.profile?.socialLinks?.instagram },
        { label: 'LinkedIn', href: props.profile?.socialLinks?.linkedin },
        { label: 'GitHub', href: props.profile?.socialLinks?.github },
    ].filter((link): link is { label: string; href: string } => !!link.href),
);

const initial = computed(() => companyName.value.charAt(0).toUpperCase());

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
</script>

<template>
    <div
        class="min-h-screen bg-white text-slate-900 selection:bg-emerald-600 selection:text-white dark:bg-slate-950 dark:text-slate-100"
    >
        <header
            class="sticky top-0 z-40 border-b border-slate-200 bg-white/90 backdrop-blur dark:border-slate-800 dark:bg-slate-950/90"
        >
            <div
                class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4"
            >
                <a href="#atas" class="flex items-center gap-3">
                    <span
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white"
                    >
                        {{ initial }}
                    </span>
                    <span class="truncate text-sm font-semibold">
                        {{ companyName }}
                    </span>
                </a>

                <nav class="hidden items-center gap-1 text-sm md:flex">
                    <a
                        v-if="services.length"
                        href="#layanan"
                        class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        {{ t('Services') }}
                    </a>
                    <a
                        v-if="portfolio.length"
                        href="#karya"
                        class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        {{ t('Work showcase') }}
                    </a>
                    <a
                        v-if="faqList.length"
                        href="#faq"
                        class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        {{ t('FAQ') }}
                    </a>
                    <a
                        href="#kontak"
                        class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        {{ t('Contact') }}
                    </a>
                </nav>

                <a
                    href="#kontak"
                    class="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                >
                    {{ t('Get in touch') }}
                    <ArrowRight class="h-4 w-4" />
                </a>
            </div>
        </header>

        <main id="atas">
            <section class="mx-auto max-w-6xl px-4 py-16 md:py-24">
                <div class="grid items-center gap-10 md:grid-cols-2">
                    <div>
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300"
                        >
                            <Sparkles class="h-3.5 w-3.5" />
                            {{ team.name }}
                        </span>

                        <h1
                            class="mt-5 text-4xl leading-tight font-bold tracking-tight md:text-5xl"
                        >
                            {{ companyName }}
                        </h1>
                        <p
                            class="mt-4 max-w-xl text-lg text-slate-600 dark:text-slate-300"
                        >
                            {{ tagline }}
                        </p>

                        <div class="mt-8 flex flex-wrap gap-3">
                            <a
                                href="#kontak"
                                class="inline-flex items-center gap-2 rounded-full bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200"
                            >
                                {{ t('Start a conversation') }}
                                <ArrowRight class="h-4 w-4" />
                            </a>
                            <a
                                v-if="whatsappLink"
                                :href="whatsappLink"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-2 rounded-full border border-slate-300 px-5 py-3 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-900"
                            >
                                <MessageSquare class="h-4 w-4" />
                                {{ t('WhatsApp') }}
                            </a>
                        </div>
                    </div>

                    <div class="relative">
                        <div
                            class="aspect-[4/3] rounded-3xl bg-gradient-to-br from-emerald-100 via-white to-slate-100 p-6 dark:from-emerald-950 dark:via-slate-900 dark:to-slate-950"
                        >
                            <div
                                class="flex h-full flex-col justify-between rounded-2xl border border-white/80 bg-white/70 p-6 shadow-sm backdrop-blur dark:border-slate-800 dark:bg-slate-900/70"
                            >
                                <span
                                    class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-600 text-lg font-bold text-white"
                                >
                                    {{ initial }}
                                </span>
                                <div>
                                    <p class="text-lg font-semibold">
                                        {{ companyName }}
                                    </p>
                                    <p
                                        class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                                    >
                                        {{ team.name }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section
                v-if="aboutText"
                class="border-y border-slate-200 bg-slate-50/70 dark:border-slate-800 dark:bg-slate-900/40"
            >
                <div
                    class="mx-auto grid max-w-6xl gap-6 px-4 py-14 md:grid-cols-3"
                >
                    <h2 class="text-2xl font-bold tracking-tight md:col-span-1">
                        {{ t('About us') }}
                    </h2>
                    <p
                        class="leading-relaxed whitespace-pre-line text-slate-600 md:col-span-2 dark:text-slate-300"
                    >
                        {{ aboutText }}
                    </p>
                </div>
            </section>

            <section
                v-if="services.length"
                id="layanan"
                class="mx-auto max-w-6xl px-4 py-16"
            >
                <div class="flex items-end justify-between gap-4">
                    <h2 class="text-2xl font-bold tracking-tight md:text-3xl">
                        {{ t('What we do') }}
                    </h2>
                    <span class="text-sm text-slate-500 dark:text-slate-400">
                        {{ services.length }} layanan
                    </span>
                </div>

                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="service in services"
                        :key="service.id"
                        class="rounded-2xl border border-slate-200 p-5 transition hover:border-emerald-300 hover:shadow-sm dark:border-slate-800 dark:hover:border-emerald-800"
                    >
                        <h3 class="font-semibold">{{ service.name }}</h3>
                        <p
                            v-if="service.desc"
                            class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300"
                        >
                            {{ service.desc }}
                        </p>
                    </article>
                </div>
            </section>

            <section
                v-if="portfolio.length"
                id="karya"
                class="border-y border-slate-200 bg-slate-50/70 dark:border-slate-800 dark:bg-slate-900/40"
            >
                <div class="mx-auto max-w-6xl px-4 py-16">
                    <h2 class="text-2xl font-bold tracking-tight md:text-3xl">
                        {{ t('Selected work') }}
                    </h2>

                    <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        <article
                            v-for="item in portfolio"
                            :key="item.id"
                            class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                v-if="item.imageUrl"
                                class="aspect-video bg-slate-100 dark:bg-slate-800"
                            >
                                <img
                                    :src="item.imageUrl"
                                    :alt="item.title"
                                    class="h-full w-full object-cover"
                                    loading="lazy"
                                />
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <span
                                    v-if="item.category"
                                    class="text-xs font-semibold tracking-wide text-emerald-700 uppercase dark:text-emerald-400"
                                >
                                    {{ item.category }}
                                </span>
                                <h3 class="mt-2 font-semibold">
                                    {{ item.title }}
                                </h3>
                                <p
                                    v-if="item.client"
                                    class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                                >
                                    {{ item.client }}
                                </p>
                                <p
                                    v-if="item.description"
                                    class="mt-2 line-clamp-3 text-sm text-slate-600 dark:text-slate-300"
                                >
                                    {{ item.description }}
                                </p>
                                <a
                                    v-if="item.projectUrl"
                                    :href="item.projectUrl"
                                    target="_blank"
                                    rel="noopener"
                                    class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-emerald-700 dark:text-emerald-400"
                                >
                                    {{ t('View') }}
                                    <ExternalLink class="h-3.5 w-3.5" />
                                </a>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section
                v-if="faqList.length"
                id="faq"
                class="mx-auto max-w-3xl px-4 py-16"
            >
                <h2 class="text-2xl font-bold tracking-tight md:text-3xl">
                    {{ t('Common questions (lowercase)') }}
                </h2>

                <div
                    class="mt-6 divide-y divide-slate-200 dark:divide-slate-800"
                >
                    <div
                        v-for="(item, index) in faqList"
                        :key="index"
                        class="py-4"
                    >
                        <button
                            type="button"
                            class="flex w-full items-center justify-between gap-4 text-left"
                            @click="openFaq = openFaq === index ? null : index"
                        >
                            <span class="font-medium">{{ item.question }}</span>
                            <ChevronDown
                                class="h-4 w-4 flex-shrink-0 text-slate-500 transition"
                                :class="{ 'rotate-180': openFaq === index }"
                            />
                        </button>
                        <p
                            v-if="openFaq === index"
                            class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300"
                        >
                            {{ item.answer }}
                        </p>
                    </div>
                </div>
            </section>

            <section
                id="kontak"
                class="border-t border-slate-200 bg-slate-900 text-white dark:border-slate-800"
            >
                <div
                    class="mx-auto grid max-w-6xl gap-10 px-4 py-16 md:grid-cols-2"
                >
                    <div>
                        <h2
                            class="text-2xl font-bold tracking-tight md:text-3xl"
                        >
                            {{ t('Let us talk') }}
                        </h2>
                        <p class="mt-3 max-w-md text-slate-300">
                            {{
                                t(
                                    'Send a message and the :name team will get back to you.',
                                    { name: companyName },
                                )
                            }}
                        </p>

                        <ul class="mt-8 space-y-3 text-sm text-slate-300">
                            <li
                                v-if="profile?.email"
                                class="flex items-center gap-3"
                            >
                                <Mail class="h-4 w-4 text-emerald-400" />
                                <a :href="`mailto:${profile.email}`">{{
                                    profile.email
                                }}</a>
                            </li>
                            <li
                                v-if="profile?.phone"
                                class="flex items-center gap-3"
                            >
                                <Phone class="h-4 w-4 text-emerald-400" />
                                <a :href="whatsappLink ?? '#'">{{
                                    profile.phone
                                }}</a>
                            </li>
                            <li
                                v-if="profile?.address"
                                class="flex items-start gap-3"
                            >
                                <MapPin
                                    class="mt-0.5 h-4 w-4 flex-shrink-0 text-emerald-400"
                                />
                                <span>{{ profile.address }}</span>
                            </li>
                        </ul>

                        <div
                            v-if="socialLinks.length"
                            class="mt-6 flex flex-wrap gap-3"
                        >
                            <a
                                v-for="link in socialLinks"
                                :key="link.label"
                                :href="link.href"
                                target="_blank"
                                rel="noopener"
                                class="rounded-full border border-white/20 px-3 py-1.5 text-xs font-medium text-white/90 hover:bg-white/10"
                            >
                                {{ link.label }}
                            </a>
                        </div>
                    </div>

                    <div
                        class="rounded-2xl bg-white p-6 text-slate-900 dark:bg-slate-950"
                    >
                        <p
                            v-if="submitted"
                            class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700"
                        >
                            {{ t('Thanks, your message has been sent.') }}
                        </p>

                        <form
                            v-else
                            class="grid gap-4"
                            @submit.prevent="submitContact"
                        >
                            <div class="grid gap-2">
                                <label
                                    for="modern-name"
                                    class="text-sm font-medium"
                                >
                                    {{ t('Name') }}
                                </label>
                                <input
                                    id="modern-name"
                                    v-model="form.name"
                                    type="text"
                                    required
                                    class="h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm dark:border-slate-700 dark:bg-slate-900"
                                />
                                <p
                                    v-if="form.errors.name"
                                    class="text-xs text-red-600"
                                >
                                    {{ form.errors.name }}
                                </p>
                            </div>

                            <div class="grid gap-2">
                                <label
                                    for="modern-contact"
                                    class="text-sm font-medium"
                                >
                                    {{ t('Email or WhatsApp') }}
                                </label>
                                <input
                                    id="modern-contact"
                                    v-model="form.contact"
                                    type="text"
                                    required
                                    class="h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm dark:border-slate-700 dark:bg-slate-900"
                                />
                                <p
                                    v-if="form.errors.contact"
                                    class="text-xs text-red-600"
                                >
                                    {{ form.errors.contact }}
                                </p>
                            </div>

                            <div class="grid gap-2">
                                <label
                                    for="modern-message"
                                    class="text-sm font-medium"
                                >
                                    {{ t('Message') }}
                                </label>
                                <textarea
                                    id="modern-message"
                                    v-model="form.message"
                                    rows="4"
                                    required
                                    class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"
                                />
                                <p
                                    v-if="form.errors.message"
                                    class="text-xs text-red-600"
                                >
                                    {{ form.errors.message }}
                                </p>
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
                            >
                                <Send class="h-4 w-4" />
                                {{ t('Send a message') }}
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        </main>

        <footer class="bg-slate-900 text-slate-400 dark:bg-slate-950">
            <div
                class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-8 text-sm sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="font-medium text-white">{{ companyName }}</p>
                <p>&copy; {{ new Date().getFullYear() }} {{ companyName }}</p>
            </div>
        </footer>
    </div>
</template>
