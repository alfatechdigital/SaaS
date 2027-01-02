<script setup lang="ts">
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    ChevronDown,
    Mail,
    MapPin,
    Phone,
} from 'lucide-vue-next';
import { trackEvent } from '@/lib/analytics';
import { store as contactStore } from '@/routes/public/contact';
import { useTranslations } from '@/composables/useTranslations';
import type { CompanyProfile, PortfolioItem } from '@/types';

/**
 * "Editorial": a magazine-like layout for organisations with a story to tell.
 *
 * Same data contract as the other templates — profile, services, portfolio, FAQ,
 * contact — arranged with serif type, rules, and numbered sections. Switching to
 * it never changes the tenant's content or the controller-owned SEO.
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
        t('Our profile, services and work, written calmly.'),
);

const aboutText = computed(() => props.profile?.about ?? '');
const services = computed(() => props.profile?.services ?? []);
const faqList = computed(() => props.profile?.faq ?? []);

const featured = computed<PortfolioItem | null>(
    () => props.portfolio[0] ?? null,
);
const rest = computed(() => props.portfolio.slice(1));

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

const number = (index: number): string => String(index + 1).padStart(2, '0');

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
        class="min-h-screen bg-[#faf7f2] font-sans text-stone-900 selection:bg-amber-700 selection:text-white dark:bg-stone-950 dark:text-stone-100"
    >
        <header class="border-b border-stone-300 dark:border-stone-800">
            <div class="mx-auto max-w-5xl px-4 py-4">
                <div
                    class="flex items-center justify-between gap-4 text-[11px] font-semibold tracking-[0.2em] text-stone-500 uppercase dark:text-stone-400"
                >
                    <span>{{ team.name }}</span>
                    <span class="hidden sm:block">{{
                        t('Profile & work')
                    }}</span>
                    <a
                        href="#kontak"
                        class="hover:text-stone-900 dark:hover:text-white"
                    >
                        {{ t('Contact') }}
                    </a>
                </div>

                <div
                    class="mt-4 flex flex-col gap-3 border-y border-stone-300 py-6 sm:flex-row sm:items-end sm:justify-between dark:border-stone-800"
                >
                    <h1
                        class="font-serif text-3xl leading-tight font-bold tracking-tight sm:text-4xl"
                    >
                        {{ companyName }}
                    </h1>
                    <p
                        class="max-w-sm text-sm leading-relaxed text-stone-600 dark:text-stone-300"
                    >
                        {{ tagline }}
                    </p>
                </div>

                <nav
                    class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-xs font-semibold tracking-wide uppercase"
                >
                    <a
                        v-if="aboutText"
                        href="#tentang"
                        class="hover:underline"
                        >{{ t('About') }}</a
                    >
                    <a
                        v-if="services.length"
                        href="#layanan"
                        class="hover:underline"
                        >{{ t('Services') }}</a
                    >
                    <a
                        v-if="portfolio.length"
                        href="#karya"
                        class="hover:underline"
                        >{{ t('Work showcase') }}</a
                    >
                    <a
                        v-if="faqList.length"
                        href="#faq"
                        class="hover:underline"
                        >{{ t('FAQ') }}</a
                    >
                    <a href="#kontak" class="hover:underline">{{
                        t('Contact')
                    }}</a>
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-4">
            <section
                v-if="aboutText"
                id="tentang"
                class="grid gap-8 border-b border-stone-300 py-14 md:grid-cols-12 dark:border-stone-800"
            >
                <p
                    class="text-[11px] font-semibold tracking-[0.2em] text-amber-800 uppercase md:col-span-2 dark:text-amber-500"
                >
                    {{ t('About') }}
                </p>
                <p
                    class="font-serif text-lg leading-relaxed text-stone-800 first-letter:float-left first-letter:mt-1 first-letter:mr-2 first-letter:font-serif first-letter:text-6xl first-letter:leading-none first-letter:font-bold md:col-span-10 md:text-xl dark:text-stone-200"
                >
                    {{ aboutText }}
                </p>
            </section>

            <section
                v-if="services.length"
                id="layanan"
                class="border-b border-stone-300 py-14 dark:border-stone-800"
            >
                <div class="flex items-baseline justify-between gap-4">
                    <h2 class="font-serif text-2xl font-bold tracking-tight">
                        {{ t('Services') }}
                    </h2>
                    <span
                        class="text-[11px] tracking-[0.2em] text-stone-500 uppercase"
                    >
                        {{ services.length }} bagian
                    </span>
                </div>

                <ol
                    class="mt-8 divide-y divide-stone-300 dark:divide-stone-800"
                >
                    <li
                        v-for="(service, index) in services"
                        :key="service.id"
                        class="grid gap-2 py-5 sm:grid-cols-12 sm:gap-6"
                    >
                        <span
                            class="font-serif text-lg text-amber-800 sm:col-span-1 dark:text-amber-500"
                        >
                            {{ number(index) }}
                        </span>
                        <h3 class="text-lg font-semibold sm:col-span-4">
                            {{ service.name }}
                        </h3>
                        <p
                            v-if="service.desc"
                            class="text-sm leading-relaxed text-stone-600 sm:col-span-7 dark:text-stone-300"
                        >
                            {{ service.desc }}
                        </p>
                    </li>
                </ol>
            </section>

            <section
                v-if="portfolio.length"
                id="karya"
                class="border-b border-stone-300 py-14 dark:border-stone-800"
            >
                <h2 class="font-serif text-2xl font-bold tracking-tight">
                    {{ t('Work showcase') }}
                </h2>

                <article
                    v-if="featured"
                    class="mt-8 grid gap-6 border-b border-stone-300 pb-10 md:grid-cols-12 dark:border-stone-800"
                >
                    <div class="md:col-span-7">
                        <div
                            v-if="featured.imageUrl"
                            class="aspect-[16/10] overflow-hidden bg-stone-200 dark:bg-stone-800"
                        >
                            <img
                                :src="featured.imageUrl"
                                :alt="featured.title"
                                class="h-full w-full object-cover"
                                loading="lazy"
                            />
                        </div>
                        <div
                            v-else
                            class="flex aspect-[16/10] items-center justify-center bg-stone-200 font-serif text-4xl text-stone-400 dark:bg-stone-800 dark:text-stone-600"
                        >
                            {{ companyName.charAt(0) }}
                        </div>
                    </div>

                    <div class="md:col-span-5">
                        <p
                            class="text-[11px] font-semibold tracking-[0.2em] text-amber-800 uppercase dark:text-amber-500"
                        >
                            {{ featured.category ?? t('Selected work') }}
                        </p>
                        <h3
                            class="mt-3 font-serif text-2xl leading-snug font-bold"
                        >
                            {{ featured.title }}
                        </h3>
                        <p
                            v-if="featured.client"
                            class="mt-2 text-sm text-stone-500 dark:text-stone-400"
                        >
                            {{ featured.client }}
                        </p>
                        <p
                            v-if="featured.description"
                            class="mt-4 text-sm leading-relaxed text-stone-600 dark:text-stone-300"
                        >
                            {{ featured.description }}
                        </p>
                        <a
                            v-if="featured.projectUrl"
                            :href="featured.projectUrl"
                            target="_blank"
                            rel="noopener"
                            class="mt-5 inline-flex items-center gap-1 border-b border-stone-900 pb-0.5 text-sm font-semibold dark:border-stone-100"
                        >
                            {{ t('Read more') }}
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </a>
                    </div>
                </article>

                <div
                    v-if="rest.length"
                    class="divide-y divide-stone-300 dark:divide-stone-800"
                >
                    <article
                        v-for="item in rest"
                        :key="item.id"
                        class="grid gap-2 py-6 sm:grid-cols-12 sm:gap-6"
                    >
                        <p
                            class="text-xs text-stone-500 sm:col-span-2 dark:text-stone-400"
                        >
                            {{ item.category ?? t('Work showcase') }}
                        </p>
                        <h3 class="font-serif text-xl font-bold sm:col-span-5">
                            {{ item.title }}
                        </h3>
                        <p
                            v-if="item.description"
                            class="text-sm leading-relaxed text-stone-600 sm:col-span-4 dark:text-stone-300"
                        >
                            {{ item.description }}
                        </p>
                        <a
                            v-if="item.projectUrl"
                            :href="item.projectUrl"
                            target="_blank"
                            rel="noopener"
                            class="text-sm font-semibold text-amber-800 sm:col-span-1 dark:text-amber-500"
                            :aria-label="t('Open work')"
                        >
                            <ArrowUpRight class="h-4 w-4" />
                        </a>
                    </article>
                </div>
            </section>

            <section
                v-if="faqList.length"
                id="faq"
                class="grid gap-8 border-b border-stone-300 py-14 md:grid-cols-12 dark:border-stone-800"
            >
                <div class="md:col-span-4">
                    <h2 class="font-serif text-2xl font-bold tracking-tight">
                        {{ t('Q&A') }}
                    </h2>
                    <p class="mt-2 text-sm text-stone-600 dark:text-stone-300">
                        {{
                            t(
                                'The questions we hear most before working together.',
                            )
                        }}
                    </p>
                </div>

                <div
                    class="divide-y divide-stone-300 md:col-span-8 dark:divide-stone-800"
                >
                    <div
                        v-for="(item, index) in faqList"
                        :key="index"
                        class="py-4"
                    >
                        <button
                            type="button"
                            class="flex w-full items-start justify-between gap-4 text-left"
                            @click="openFaq = openFaq === index ? null : index"
                        >
                            <span class="font-serif text-lg font-semibold">
                                {{ item.question }}
                            </span>
                            <ChevronDown
                                class="mt-1 h-4 w-4 flex-shrink-0 text-stone-500 transition"
                                :class="{ 'rotate-180': openFaq === index }"
                            />
                        </button>
                        <p
                            v-if="openFaq === index"
                            class="mt-2 text-sm leading-relaxed text-stone-600 dark:text-stone-300"
                        >
                            {{ item.answer }}
                        </p>
                    </div>
                </div>
            </section>

            <section id="kontak" class="grid gap-10 py-14 md:grid-cols-12">
                <div class="md:col-span-5">
                    <p
                        class="text-[11px] font-semibold tracking-[0.2em] text-amber-800 uppercase dark:text-amber-500"
                    >
                        {{ t('Contact') }}
                    </p>
                    <h2
                        class="mt-3 font-serif text-3xl font-bold tracking-tight"
                    >
                        {{ t('Let us discuss') }}
                    </h2>
                    <p
                        class="mt-3 text-sm leading-relaxed text-stone-600 dark:text-stone-300"
                    >
                        Tulis pesan singkat tentang kebutuhan Anda; tim
                        {{ companyName }} akan menjawab.
                    </p>

                    <ul class="mt-8 space-y-3 text-sm">
                        <li
                            v-if="profile?.email"
                            class="flex items-center gap-3"
                        >
                            <Mail
                                class="h-4 w-4 text-amber-800 dark:text-amber-500"
                            />
                            <a
                                :href="`mailto:${profile.email}`"
                                class="hover:underline"
                            >
                                {{ profile.email }}
                            </a>
                        </li>
                        <li
                            v-if="profile?.phone"
                            class="flex items-center gap-3"
                        >
                            <Phone
                                class="h-4 w-4 text-amber-800 dark:text-amber-500"
                            />
                            <a
                                :href="whatsappLink ?? '#'"
                                class="hover:underline"
                            >
                                {{ profile.phone }}
                            </a>
                        </li>
                        <li
                            v-if="profile?.address"
                            class="flex items-start gap-3"
                        >
                            <MapPin
                                class="mt-0.5 h-4 w-4 flex-shrink-0 text-amber-800 dark:text-amber-500"
                            />
                            <span class="text-stone-600 dark:text-stone-300">
                                {{ profile.address }}
                            </span>
                        </li>
                    </ul>

                    <div
                        v-if="socialLinks.length"
                        class="mt-6 flex flex-wrap gap-3 text-xs"
                    >
                        <a
                            v-for="link in socialLinks"
                            :key="link.label"
                            :href="link.href"
                            target="_blank"
                            rel="noopener"
                            class="border-b border-stone-400 pb-0.5 font-semibold hover:border-stone-900 dark:border-stone-600"
                        >
                            {{ link.label }}
                        </a>
                    </div>
                </div>

                <div class="md:col-span-7">
                    <p
                        v-if="submitted"
                        class="border border-amber-700 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200"
                    >
                        {{ t('Thanks, your message has been sent.') }}
                    </p>

                    <form
                        v-else
                        class="grid gap-5"
                        @submit.prevent="submitContact"
                    >
                        <div class="grid gap-1.5">
                            <label
                                for="editorial-name"
                                class="text-xs font-semibold tracking-wide uppercase"
                            >
                                {{ t('Name') }}
                            </label>
                            <input
                                id="editorial-name"
                                v-model="form.name"
                                type="text"
                                required
                                class="h-11 border-0 border-b border-stone-400 bg-transparent px-0 text-base focus:border-stone-900 focus:ring-0 dark:border-stone-600 dark:focus:border-stone-100"
                            />
                            <p
                                v-if="form.errors.name"
                                class="text-xs text-red-700"
                            >
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <div class="grid gap-1.5">
                            <label
                                for="editorial-contact"
                                class="text-xs font-semibold tracking-wide uppercase"
                            >
                                {{ t('Email or WhatsApp') }}
                            </label>
                            <input
                                id="editorial-contact"
                                v-model="form.contact"
                                type="text"
                                required
                                class="h-11 border-0 border-b border-stone-400 bg-transparent px-0 text-base focus:border-stone-900 focus:ring-0 dark:border-stone-600 dark:focus:border-stone-100"
                            />
                            <p
                                v-if="form.errors.contact"
                                class="text-xs text-red-700"
                            >
                                {{ form.errors.contact }}
                            </p>
                        </div>

                        <div class="grid gap-1.5">
                            <label
                                for="editorial-message"
                                class="text-xs font-semibold tracking-wide uppercase"
                            >
                                {{ t('Message') }}
                            </label>
                            <textarea
                                id="editorial-message"
                                v-model="form.message"
                                rows="4"
                                required
                                class="border-0 border-b border-stone-400 bg-transparent px-0 text-base focus:border-stone-900 focus:ring-0 dark:border-stone-600 dark:focus:border-stone-100"
                            />
                            <p
                                v-if="form.errors.message"
                                class="text-xs text-red-700"
                            >
                                {{ form.errors.message }}
                            </p>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="justify-self-start border border-stone-900 px-6 py-3 text-xs font-bold tracking-[0.2em] uppercase transition hover:bg-stone-900 hover:text-[#faf7f2] disabled:opacity-60 dark:border-stone-100 dark:hover:bg-stone-100 dark:hover:text-stone-950"
                        >
                            {{ t('Send a message') }}
                        </button>
                    </form>
                </div>
            </section>
        </main>

        <footer class="border-t border-stone-300 dark:border-stone-800">
            <div
                class="mx-auto flex max-w-5xl flex-col gap-2 px-4 py-8 text-xs text-stone-500 sm:flex-row sm:items-center sm:justify-between dark:text-stone-400"
            >
                <p
                    class="font-serif text-base font-bold text-stone-900 dark:text-stone-100"
                >
                    {{ companyName }}
                </p>
                <p>&copy; {{ new Date().getFullYear() }} {{ companyName }}</p>
            </div>
        </footer>
    </div>
</template>
