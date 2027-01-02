<script setup lang="ts">
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import {
    ArrowRight,
    Building2,
    CheckCircle2,
    ChevronDown,
    ExternalLink,
    Mail,
    MapPin,
    MessageCircle,
    Package,
    Phone,
    Send,
    Sparkles,
} from 'lucide-vue-next';
import { trackEvent } from '@/lib/analytics';
import { store as contactStore } from '@/routes/public/contact';
import { useTranslations } from '@/composables/useTranslations';
import type { CompanyProfile, PortfolioItem } from '@/types';

/**
 * "Netral": a neutral, universal layout for any kind of organisation.
 *
 * The sections are identical in contract to the other templates (profile,
 * services, products, portfolio, FAQ, contact) and only render when the tenant
 * has filled the matching data. It is intended as the clean starting point for
 * teams that have not settled on a visual direction yet.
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
        t('Official profile of :name: services, work and contact.', {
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

const whatsappLink = computed(() => {
    const digits = phone.value.replace(/[^0-9]/g, '');

    return digits ? `https://wa.me/${digits}` : null;
});

const socialLinks = computed(() =>
    [
        { label: t('Website'), href: props.profile?.socialLinks?.website },
        { label: 'Instagram', href: props.profile?.socialLinks?.instagram },
        { label: 'LinkedIn', href: props.profile?.socialLinks?.linkedin },
        { label: 'GitHub', href: props.profile?.socialLinks?.github },
    ].filter((link): link is { label: string; href: string } => !!link.href),
);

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
            href: '#karya',
            label: t('Work showcase'),
            show: props.portfolio.length > 0,
        },
        { href: '#faq', label: t('FAQ'), show: faqList.value.length > 0 },
        { href: '#kontak', label: t('Contact'), show: true },
    ].filter((link) => link.show),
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
        class="min-h-screen bg-stone-50 text-slate-900 selection:bg-teal-600 selection:text-white dark:bg-slate-950 dark:text-slate-100"
    >
        <header
            class="sticky top-0 z-40 border-b border-slate-200/80 bg-stone-50/90 backdrop-blur dark:border-slate-800 dark:bg-slate-950/90"
        >
            <div
                class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6"
            >
                <a href="#atas" class="flex min-w-0 items-center gap-3">
                    <span
                        class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-teal-700 text-sm font-bold text-white"
                    >
                        {{ initial }}
                    </span>
                    <span class="min-w-0">
                        <span
                            class="block truncate text-sm font-bold sm:text-base"
                        >
                            {{ companyName }}
                        </span>
                        <span
                            class="block max-w-48 truncate text-[11px] text-slate-500 sm:max-w-xs dark:text-slate-400"
                        >
                            {{ tagline }}
                        </span>
                    </span>
                </a>

                <nav
                    class="hidden items-center gap-1 text-sm md:flex"
                    :aria-label="t('Main navigation')"
                >
                    <a
                        v-for="link in navLinks"
                        :key="link.href"
                        :href="link.href"
                        class="rounded-lg px-3 py-2 text-slate-600 transition-colors hover:bg-white hover:text-teal-700 dark:text-slate-300 dark:hover:bg-slate-900 dark:hover:text-teal-300"
                    >
                        {{ link.label }}
                    </a>
                </nav>

                <a
                    href="#kontak"
                    class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2 text-sm font-bold text-white transition-colors hover:bg-teal-800"
                >
                    {{ t('Reach out') }}
                    <ArrowRight class="h-4 w-4" />
                </a>
            </div>
        </header>

        <main id="atas">
            <section
                class="border-b border-slate-200/80 bg-white dark:border-slate-800 dark:bg-slate-900/40"
            >
                <div
                    class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-16 sm:px-6 md:grid-cols-2 md:py-24"
                >
                    <div>
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-teal-50 px-3 py-1 text-xs font-bold text-teal-800 dark:bg-teal-950/60 dark:text-teal-300"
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
                            class="mt-4 max-w-xl text-lg leading-relaxed text-slate-600 dark:text-slate-300"
                        >
                            {{ tagline }}
                        </p>
                        <div class="mt-7 flex flex-wrap gap-3">
                            <a
                                href="#kontak"
                                class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-5 py-3 text-sm font-bold text-white transition-colors hover:bg-teal-800"
                            >
                                {{ t('Send message') }}
                                <ArrowRight class="h-4 w-4" />
                            </a>
                            <a
                                v-if="props.portfolio.length > 0"
                                href="#karya"
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-bold text-slate-700 transition-colors hover:border-teal-200 hover:text-teal-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-teal-900 dark:hover:text-teal-300"
                            >
                                {{ t('View work') }}
                            </a>
                        </div>
                    </div>

                    <div
                        class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                    >
                        <h2
                            class="text-sm font-bold tracking-wide text-slate-500 uppercase dark:text-slate-400"
                        >
                            {{ t('Brief information') }}
                        </h2>
                        <ul class="mt-4 space-y-3 text-sm">
                            <li
                                v-if="contactPerson"
                                class="flex items-start gap-3"
                            >
                                <Building2
                                    class="mt-0.5 h-4 w-4 flex-shrink-0 text-teal-700 dark:text-teal-400"
                                />
                                <span>
                                    <span
                                        class="block text-[11px] font-bold text-slate-400 uppercase"
                                        >{{ t('Point of contact') }}</span
                                    >
                                    {{ contactPerson }}
                                </span>
                            </li>
                            <li v-if="email" class="flex items-start gap-3">
                                <Mail
                                    class="mt-0.5 h-4 w-4 flex-shrink-0 text-teal-700 dark:text-teal-400"
                                />
                                <a
                                    :href="`mailto:${email}`"
                                    class="hover:text-teal-700 dark:hover:text-teal-300"
                                >
                                    {{ email }}
                                </a>
                            </li>
                            <li v-if="phone" class="flex items-start gap-3">
                                <Phone
                                    class="mt-0.5 h-4 w-4 flex-shrink-0 text-teal-700 dark:text-teal-400"
                                />
                                <a
                                    :href="`tel:${phone}`"
                                    class="hover:text-teal-700 dark:hover:text-teal-300"
                                >
                                    {{ phone }}
                                </a>
                            </li>
                            <li v-if="address" class="flex items-start gap-3">
                                <MapPin
                                    class="mt-0.5 h-4 w-4 flex-shrink-0 text-teal-700 dark:text-teal-400"
                                />
                                <span>{{ address }}</span>
                            </li>
                            <li
                                v-if="
                                    !contactPerson &&
                                    !email &&
                                    !phone &&
                                    !address
                                "
                                class="text-slate-500 dark:text-slate-400"
                            >
                                {{
                                    t('Use the contact form below to reach us.')
                                }}
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            <section
                v-if="aboutText"
                id="tentang"
                class="mx-auto max-w-6xl px-4 py-16 sm:px-6"
            >
                <div class="grid gap-8 md:grid-cols-12">
                    <div class="md:col-span-4">
                        <p
                            class="text-xs font-bold tracking-[0.2em] text-teal-700 uppercase dark:text-teal-400"
                        >
                            {{ t('About') }}
                        </p>
                        <h2
                            class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl"
                        >
                            {{ companyName }}
                        </h2>
                    </div>
                    <p
                        class="text-base leading-relaxed whitespace-pre-line text-slate-600 md:col-span-8 dark:text-slate-300"
                    >
                        {{ aboutText }}
                    </p>
                </div>
            </section>

            <section
                v-if="services.length > 0"
                id="layanan"
                class="border-y border-slate-200/80 bg-white py-16 dark:border-slate-800 dark:bg-slate-900/40"
            >
                <div class="mx-auto max-w-6xl px-4 sm:px-6">
                    <div class="max-w-xl">
                        <p
                            class="text-xs font-bold tracking-[0.2em] text-teal-700 uppercase dark:text-teal-400"
                        >
                            {{ t('Services') }}
                        </p>
                        <h2
                            class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl"
                        >
                            {{ t('Services available') }}
                        </h2>
                    </div>
                    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <article
                            v-for="service in services"
                            :key="service.id"
                            class="rounded-2xl border border-slate-200 bg-stone-50 p-5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex h-9 w-9 items-center justify-center rounded-lg bg-teal-100 text-teal-800 dark:bg-teal-950/60 dark:text-teal-300"
                            >
                                <CheckCircle2 class="h-4 w-4" />
                            </div>
                            <h3 class="mt-3 font-bold">{{ service.name }}</h3>
                            <p
                                class="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-400"
                            >
                                {{ service.desc }}
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <section
                v-if="products.length > 0"
                id="produk"
                class="mx-auto max-w-6xl px-4 py-16 sm:px-6"
            >
                <div class="max-w-xl">
                    <p
                        class="text-xs font-bold tracking-[0.2em] text-teal-700 uppercase dark:text-teal-400"
                    >
                        {{ t('Product') }}
                    </p>
                    <h2
                        class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl"
                    >
                        {{ t('Products & offers') }}
                    </h2>
                </div>
                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="product in products"
                        :key="product.id"
                        class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                    >
                        <Package
                            class="h-5 w-5 text-teal-700 dark:text-teal-400"
                        />
                        <h3 class="mt-3 font-bold">{{ product.name }}</h3>
                        <p
                            class="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-400"
                        >
                            {{ product.desc }}
                        </p>
                    </article>
                </div>
            </section>

            <section
                v-if="props.portfolio.length > 0"
                id="karya"
                class="border-y border-slate-200/80 bg-white py-16 dark:border-slate-800 dark:bg-slate-900/40"
            >
                <div class="mx-auto max-w-6xl px-4 sm:px-6">
                    <div class="max-w-xl">
                        <p
                            class="text-xs font-bold tracking-[0.2em] text-teal-700 uppercase dark:text-teal-400"
                        >
                            {{ t('Work showcase') }}
                        </p>
                        <h2
                            class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl"
                        >
                            {{ t('Portfolio') }}
                        </h2>
                    </div>
                    <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        <article
                            v-for="item in props.portfolio"
                            :key="item.id"
                            class="overflow-hidden rounded-2xl border border-slate-200 bg-stone-50 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <img
                                v-if="item.imageUrl"
                                :src="item.imageUrl"
                                :alt="item.title"
                                class="aspect-[16/10] w-full object-cover"
                            />
                            <div
                                v-else
                                class="flex aspect-[16/10] w-full items-center justify-center bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-600"
                            >
                                <Building2 class="h-8 w-8" />
                            </div>
                            <div class="p-4">
                                <p
                                    v-if="item.category"
                                    class="text-[11px] font-bold text-teal-700 uppercase dark:text-teal-400"
                                >
                                    {{ item.category }}
                                </p>
                                <h3 class="mt-1 font-bold">
                                    {{ item.title }}
                                </h3>
                                <p
                                    v-if="item.client"
                                    class="text-xs text-slate-500 dark:text-slate-400"
                                >
                                    {{ item.client }}
                                </p>
                                <p
                                    v-if="item.description"
                                    class="mt-2 line-clamp-2 text-sm text-slate-600 dark:text-slate-400"
                                >
                                    {{ item.description }}
                                </p>
                                <a
                                    v-if="item.projectUrl"
                                    :href="item.projectUrl"
                                    target="_blank"
                                    rel="noreferrer"
                                    class="mt-3 inline-flex items-center gap-1.5 text-xs font-bold text-teal-700 hover:underline dark:text-teal-400"
                                >
                                    {{ t('Visit') }}
                                    <ExternalLink class="h-3.5 w-3.5" />
                                </a>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section
                v-if="faqList.length > 0"
                id="faq"
                class="mx-auto max-w-4xl px-4 py-16 sm:px-6"
            >
                <div class="text-center">
                    <p
                        class="text-xs font-bold tracking-[0.2em] text-teal-700 uppercase dark:text-teal-400"
                    >
                        {{ t('FAQ') }}
                    </p>
                    <h2
                        class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl"
                    >
                        {{ t('Common questions') }}
                    </h2>
                </div>
                <div class="mt-8 space-y-3">
                    <div
                        v-for="(item, index) in faqList"
                        :key="index"
                        class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
                    >
                        <button
                            type="button"
                            class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left"
                            @click="openFaq = openFaq === index ? null : index"
                        >
                            <span class="text-sm font-bold">
                                {{ item.question }}
                            </span>
                            <ChevronDown
                                class="h-4 w-4 flex-shrink-0 text-slate-400 transition-transform"
                                :class="openFaq === index ? 'rotate-180' : ''"
                            />
                        </button>
                        <p
                            v-if="openFaq === index"
                            class="border-t border-slate-100 px-5 py-4 text-sm leading-relaxed text-slate-600 dark:border-slate-800 dark:text-slate-400"
                        >
                            {{ item.answer }}
                        </p>
                    </div>
                </div>
            </section>

            <section
                id="kontak"
                class="border-t border-slate-200/80 bg-white py-16 dark:border-slate-800 dark:bg-slate-900/40"
            >
                <div
                    class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-6 md:grid-cols-2"
                >
                    <div>
                        <p
                            class="text-xs font-bold tracking-[0.2em] text-teal-700 uppercase dark:text-teal-400"
                        >
                            {{ t('Contact') }}
                        </p>
                        <h2
                            class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl"
                        >
                            {{ t('Contact us') }}
                        </h2>
                        <p
                            class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-400"
                        >
                            {{
                                t(
                                    'Any questions or want to work together? Send a message using the form.',
                                )
                            }}
                        </p>
                        <div class="mt-5 flex flex-wrap gap-2">
                            <a
                                v-if="whatsappLink"
                                :href="whatsappLink"
                                target="_blank"
                                rel="noreferrer"
                                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-700"
                            >
                                <MessageCircle class="h-4 w-4" />
                                {{ t('WhatsApp') }}
                            </a>
                            <a
                                v-for="social in socialLinks"
                                :key="social.label"
                                :href="social.href"
                                target="_blank"
                                rel="noreferrer"
                                class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:border-teal-200 hover:text-teal-700 dark:border-slate-700 dark:text-slate-300 dark:hover:border-teal-900 dark:hover:text-teal-300"
                            >
                                {{ social.label }}
                            </a>
                        </div>
                    </div>

                    <div
                        class="rounded-2xl border border-slate-200 bg-stone-50 p-6 dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div
                            v-if="submitted"
                            class="rounded-xl border border-emerald-200 bg-emerald-50 p-5 text-center dark:border-emerald-900 dark:bg-emerald-950/40"
                        >
                            <CheckCircle2
                                class="mx-auto h-7 w-7 text-emerald-600 dark:text-emerald-400"
                            />
                            <p
                                class="mt-2 font-bold text-emerald-900 dark:text-emerald-200"
                            >
                                {{ t('Message sent') }}
                            </p>
                            <p
                                class="mt-1 text-xs text-emerald-800/80 dark:text-emerald-300/80"
                            >
                                {{
                                    t(
                                        'We will contact you at the details you gave.',
                                    )
                                }}
                            </p>
                            <button
                                type="button"
                                class="mt-3 text-xs font-bold text-emerald-800 underline dark:text-emerald-200"
                                @click="
                                    submitted = false;
                                    form.clearErrors();
                                "
                            >
                                {{ t('Send another message') }}
                            </button>
                        </div>

                        <form
                            v-else
                            class="space-y-4"
                            @submit.prevent="submitContact"
                        >
                            <div>
                                <label
                                    for="netral-name"
                                    class="mb-1 block text-xs font-bold"
                                    >{{ t('Name') }}</label
                                >
                                <input
                                    id="netral-name"
                                    v-model="form.name"
                                    type="text"
                                    required
                                    class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:ring-2 focus:ring-teal-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800"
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
                                    for="netral-contact"
                                    class="mb-1 block text-xs font-bold"
                                    >{{ t('Email or phone') }}</label
                                >
                                <input
                                    id="netral-contact"
                                    v-model="form.contact"
                                    type="text"
                                    required
                                    class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:ring-2 focus:ring-teal-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800"
                                />
                                <p
                                    v-if="form.errors.contact"
                                    class="mt-1 text-xs text-rose-600"
                                >
                                    {{ form.errors.contact }}
                                </p>
                            </div>
                            <div>
                                <label
                                    for="netral-message"
                                    class="mb-1 block text-xs font-bold"
                                    >{{ t('Message') }}</label
                                >
                                <textarea
                                    id="netral-message"
                                    v-model="form.message"
                                    rows="4"
                                    required
                                    class="w-full rounded-xl border border-slate-200 bg-white p-3 text-sm focus:ring-2 focus:ring-teal-600 focus:outline-none dark:border-slate-700 dark:bg-slate-800"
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
                                class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-800 disabled:opacity-60"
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
            </section>
        </main>

        <footer class="border-t border-slate-200/80 py-8 dark:border-slate-800">
            <div
                class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 text-center text-xs text-slate-500 sm:flex-row sm:px-6 sm:text-left dark:text-slate-400"
            >
                <span>
                    &copy; {{ new Date().getFullYear() }} {{ companyName }}
                </span>
                <div class="flex flex-wrap items-center justify-center gap-4">
                    <a
                        v-for="link in navLinks"
                        :key="link.href"
                        :href="link.href"
                        class="hover:text-teal-700 dark:hover:text-teal-400"
                    >
                        {{ link.label }}
                    </a>
                    <a
                        href="/login"
                        class="hover:text-teal-700 dark:hover:text-teal-400"
                    >
                        {{ t('Admin login') }}
                    </a>
                </div>
            </div>
        </footer>
    </div>
</template>
