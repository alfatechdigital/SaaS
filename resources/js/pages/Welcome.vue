<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { Component } from 'vue';
import { computed, ref } from 'vue';
import {
    ArrowRight,
    BarChart3,
    Check,
    ChevronDown,
    Globe2,
    LayoutTemplate,
    MessageSquare,
    ShieldCheck,
    Sparkles,
    Users,
    Zap,
} from 'lucide-vue-next';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';
import { Button } from '@/components/ui/button';

type LandingFeature = { icon: string; title: string; description: string };
type LandingFaq = { question: string; answer: string };

type Landing = {
    brand: { name: string; tagline: string };
    hero: {
        badge: string | null;
        title: string;
        subtitle: string;
        primary_cta: string;
        secondary_cta: string | null;
    };
    about: { title: string; body: string };
    features: LandingFeature[];
    faq: LandingFaq[];
    contact: {
        email: string | null;
        whatsapp: string | null;
        address: string | null;
    };
    seo: { title: string; description: string };
};

type PlanCard = {
    code: string;
    name: string;
    description: string | null;
    priceMonthly: number;
    priceYearly: number | null;
    features: string[];
};

const props = defineProps<{
    landing: Landing;
    plans: PlanCard[];
    trialDays: number;
    meta: { title: string; description: string };
}>();

const interval = ref<'monthly' | 'yearly'>('monthly');
const openFaq = ref<number | null>(0);

const iconMap: Record<string, Component> = {
    layout: LayoutTemplate,
    globe: Globe2,
    users: Users,
    sparkles: Sparkles,
    shield: ShieldCheck,
    chart: BarChart3,
    zap: Zap,
    message: MessageSquare,
};

const rupiah = (value: number): string =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);

const priceFor = (plan: PlanCard): number =>
    interval.value === 'yearly' && plan.priceYearly !== null
        ? plan.priceYearly
        : plan.priceMonthly;

const priceSuffix = computed(() =>
    interval.value === 'yearly' ? '/tahun' : '/bulan',
);

const whatsappUrl = computed(() => {
    const digits = (props.landing.contact.whatsapp ?? '').replace(/\D/g, '');

    return digits === '' ? null : `https://wa.me/${digits}`;
});

const steps = [
    {
        title: 'Daftar & verifikasi email',
        body: `Buat akun baru dan dapatkan trial Basic ${props.trialDays} hari tanpa kartu kredit.`,
    },
    {
        title: 'Isi profil dan pilih template',
        body: 'Ceritakan organisasi Anda, unggah portofolio, lalu pilih tampilan yang paling cocok.',
    },
    {
        title: 'Kelola dari satu dashboard',
        body: 'Perbarui konten, pantau pemakaian, dan bayar langganan saat siap naik paket.',
    },
];
</script>

<template>
    <Head :title="meta.title">
        <meta name="description" :content="meta.description" />
    </Head>

    <div class="min-h-screen bg-white text-slate-900">
        <header
            class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur"
        >
            <div
                class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4"
            >
                <a href="#atas" class="flex items-center gap-3">
                    <span
                        class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-tr from-[#1e40af] to-[#006398] text-sm font-bold text-white"
                    >
                        {{ landing.brand.name.charAt(0) }}
                    </span>
                    <span class="flex min-w-0 flex-col">
                        <span class="truncate text-sm font-bold">
                            {{ landing.brand.name }}
                        </span>
                        <span
                            class="hidden truncate text-xs text-slate-500 sm:block"
                        >
                            {{ landing.brand.tagline }}
                        </span>
                    </span>
                </a>

                <nav class="hidden items-center gap-1 md:flex">
                    <a
                        href="#fitur"
                        class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100"
                    >
                        Fitur
                    </a>
                    <a
                        href="#paket"
                        class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100"
                    >
                        Paket
                    </a>
                    <a
                        href="#faq"
                        class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100"
                    >
                        FAQ
                    </a>
                </nav>

                <div class="flex items-center gap-2">
                    <LanguageSwitcher />
                    <a
                        href="/login"
                        class="hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 sm:block"
                    >
                        Masuk
                    </a>
                    <a href="/register">
                        <Button size="sm">Daftar</Button>
                    </a>
                </div>
            </div>
        </header>

        <main id="atas">
            <section class="relative overflow-hidden">
                <div
                    class="absolute inset-0 -z-10 bg-gradient-to-b from-blue-50 via-white to-white"
                />
                <div
                    class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-16 md:grid-cols-2 md:py-24"
                >
                    <div>
                        <span
                            v-if="landing.hero.badge"
                            class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-white px-3 py-1 text-xs font-medium text-blue-700"
                        >
                            <Sparkles class="h-3.5 w-3.5" />
                            {{ landing.hero.badge }}
                        </span>

                        <h1
                            class="mt-5 text-4xl leading-tight font-bold tracking-tight text-slate-900 md:text-5xl"
                        >
                            {{ landing.hero.title }}
                        </h1>
                        <p class="mt-4 max-w-xl text-lg text-slate-600">
                            {{ landing.hero.subtitle }}
                        </p>

                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            <a href="/register">
                                <Button size="lg" class="gap-2">
                                    {{ landing.hero.primary_cta }}
                                    <ArrowRight class="h-4 w-4" />
                                </Button>
                            </a>
                            <a v-if="landing.hero.secondary_cta" href="#paket">
                                <Button size="lg" variant="outline">
                                    {{ landing.hero.secondary_cta }}
                                </Button>
                            </a>
                        </div>

                        <p class="mt-4 text-sm text-slate-500">
                            Trial {{ trialDays }} hari · tanpa kartu kredit ·
                            data terisolasi per organisasi
                        </p>
                    </div>

                    <div class="relative">
                        <div
                            class="rounded-3xl border border-slate-200 bg-white p-5 shadow-xl shadow-blue-900/5"
                        >
                            <div
                                class="flex items-center justify-between border-b border-slate-100 pb-4"
                            >
                                <div class="flex items-center gap-2">
                                    <span
                                        class="h-2.5 w-2.5 rounded-full bg-red-400"
                                    />
                                    <span
                                        class="h-2.5 w-2.5 rounded-full bg-amber-400"
                                    />
                                    <span
                                        class="h-2.5 w-2.5 rounded-full bg-emerald-400"
                                    />
                                </div>
                                <span class="text-xs text-slate-400">
                                    {{ landing.brand.name }}
                                </span>
                            </div>

                            <div class="mt-5 grid gap-3">
                                <div class="h-24 rounded-2xl bg-slate-100" />
                                <div class="grid grid-cols-3 gap-3">
                                    <div class="h-16 rounded-xl bg-slate-100" />
                                    <div class="h-16 rounded-xl bg-slate-100" />
                                    <div class="h-16 rounded-xl bg-slate-100" />
                                </div>
                                <div class="h-3 w-3/4 rounded bg-slate-100" />
                                <div class="h-3 w-1/2 rounded bg-slate-100" />
                            </div>
                        </div>
                        <div
                            class="absolute -right-3 -bottom-4 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-lg"
                        >
                            <p class="font-semibold text-slate-900">
                                Template universal
                            </p>
                            <p class="text-xs text-slate-500">
                                Untuk bisnis, sekolah, dan komunitas
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="border-y border-slate-200 bg-slate-50/70">
                <div
                    class="mx-auto grid max-w-6xl gap-6 px-4 py-10 sm:grid-cols-3"
                >
                    <div
                        v-for="(step, index) in steps"
                        :key="step.title"
                        class="flex gap-3"
                    >
                        <span
                            class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-blue-600 text-sm font-semibold text-white"
                        >
                            {{ index + 1 }}
                        </span>
                        <div>
                            <p class="font-semibold text-slate-900">
                                {{ step.title }}
                            </p>
                            <p class="mt-1 text-sm text-slate-600">
                                {{ step.body }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section id="fitur" class="mx-auto max-w-6xl px-4 py-16">
                <div class="max-w-2xl">
                    <h2 class="text-2xl font-bold tracking-tight md:text-3xl">
                        Yang Anda dapat di setiap paket
                    </h2>
                    <p class="mt-2 text-slate-600">
                        Fitur inti tersedia untuk semua tenant; paket lebih
                        tinggi menambah modul dan kuota.
                    </p>
                </div>

                <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="feature in landing.features"
                        :key="feature.title"
                        class="rounded-2xl border border-slate-200 bg-white p-5"
                    >
                        <span
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-700"
                        >
                            <component
                                :is="iconMap[feature.icon] ?? Sparkles"
                                class="h-5 w-5"
                            />
                        </span>
                        <h3 class="mt-4 font-semibold text-slate-900">
                            {{ feature.title }}
                        </h3>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600">
                            {{ feature.description }}
                        </p>
                    </div>
                </div>
            </section>

            <section
                id="paket"
                class="border-y border-slate-200 bg-slate-50/70"
            >
                <div class="mx-auto max-w-6xl px-4 py-16">
                    <div
                        class="flex flex-col justify-between gap-4 md:flex-row md:items-end"
                    >
                        <div class="max-w-2xl">
                            <h2
                                class="text-2xl font-bold tracking-tight md:text-3xl"
                            >
                                Paket yang jelas, tanpa kejutan
                            </h2>
                            <p class="mt-2 text-slate-600">
                                Mulai dari trial Basic {{ trialDays }} hari.
                                Harga di halaman ini sama dengan yang
                                ditagihkan.
                            </p>
                        </div>

                        <div
                            class="inline-flex rounded-full border border-slate-200 bg-white p-1 text-sm"
                        >
                            <button
                                type="button"
                                class="rounded-full px-4 py-1.5 font-medium transition"
                                :class="
                                    interval === 'monthly'
                                        ? 'bg-slate-900 text-white'
                                        : 'text-slate-600'
                                "
                                @click="interval = 'monthly'"
                            >
                                Bulanan
                            </button>
                            <button
                                type="button"
                                class="rounded-full px-4 py-1.5 font-medium transition"
                                :class="
                                    interval === 'yearly'
                                        ? 'bg-slate-900 text-white'
                                        : 'text-slate-600'
                                "
                                @click="interval = 'yearly'"
                            >
                                Tahunan
                                <span class="ml-1 text-xs opacity-80">
                                    2 bulan gratis
                                </span>
                            </button>
                        </div>
                    </div>

                    <div class="mt-8 grid gap-5 md:grid-cols-3">
                        <div
                            v-for="plan in plans"
                            :key="plan.code"
                            class="relative flex flex-col rounded-2xl border bg-white p-6"
                            :class="
                                plan.code === 'plus'
                                    ? 'border-blue-600 shadow-lg shadow-blue-900/10'
                                    : 'border-slate-200'
                            "
                        >
                            <span
                                v-if="plan.code === 'plus'"
                                class="absolute -top-3 left-6 rounded-full bg-blue-600 px-3 py-1 text-xs font-semibold text-white"
                            >
                                Paling populer
                            </span>

                            <h3 class="text-lg font-bold">{{ plan.name }}</h3>
                            <p class="mt-1 min-h-10 text-sm text-slate-600">
                                {{ plan.description }}
                            </p>

                            <p class="mt-4 text-3xl font-bold tracking-tight">
                                {{ rupiah(priceFor(plan)) }}
                                <span
                                    class="text-sm font-normal text-slate-500"
                                >
                                    {{ priceSuffix }}
                                </span>
                            </p>

                            <a href="/register" class="mt-5">
                                <Button
                                    class="w-full"
                                    :variant="
                                        plan.code === 'plus'
                                            ? 'default'
                                            : 'outline'
                                    "
                                >
                                    Mulai dengan {{ plan.name }}
                                </Button>
                            </a>

                            <ul class="mt-6 space-y-2 text-sm text-slate-600">
                                <li
                                    v-for="feature in plan.features"
                                    :key="feature"
                                    class="flex items-start gap-2"
                                >
                                    <Check
                                        class="mt-0.5 h-4 w-4 flex-shrink-0 text-emerald-600"
                                    />
                                    {{ feature }}
                                </li>
                            </ul>
                        </div>
                    </div>

                    <p class="mt-6 text-sm text-slate-500">
                        Butuh fitur di luar paket? Add-on tersedia per fitur dan
                        dikelola bersama operator.
                    </p>
                </div>
            </section>

            <section class="mx-auto max-w-6xl px-4 py-16">
                <div class="grid gap-8 md:grid-cols-2">
                    <div>
                        <h2
                            class="text-2xl font-bold tracking-tight md:text-3xl"
                        >
                            {{ landing.about.title }}
                        </h2>
                    </div>
                    <p class="text-slate-600 md:text-base">
                        {{ landing.about.body }}
                    </p>
                </div>
            </section>

            <section id="faq" class="border-y border-slate-200 bg-slate-50/70">
                <div class="mx-auto max-w-3xl px-4 py-16">
                    <h2 class="text-2xl font-bold tracking-tight md:text-3xl">
                        Pertanyaan yang sering diajukan
                    </h2>

                    <div class="mt-6 divide-y divide-slate-200">
                        <div
                            v-for="(item, index) in landing.faq"
                            :key="item.question"
                            class="py-4"
                        >
                            <button
                                type="button"
                                class="flex w-full items-center justify-between gap-4 text-left"
                                @click="
                                    openFaq = openFaq === index ? null : index
                                "
                            >
                                <span class="font-medium text-slate-900">
                                    {{ item.question }}
                                </span>
                                <ChevronDown
                                    class="h-4 w-4 flex-shrink-0 text-slate-500 transition"
                                    :class="{
                                        'rotate-180': openFaq === index,
                                    }"
                                />
                            </button>
                            <p
                                v-if="openFaq === index"
                                class="mt-2 text-sm leading-relaxed text-slate-600"
                            >
                                {{ item.answer }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="mx-auto max-w-6xl px-4 py-16">
                <div
                    class="rounded-3xl bg-gradient-to-tr from-[#1e40af] to-[#006398] px-6 py-10 text-white md:px-12"
                >
                    <div
                        class="flex flex-col justify-between gap-6 md:flex-row md:items-center"
                    >
                        <div>
                            <h2
                                class="text-2xl font-bold tracking-tight md:text-3xl"
                            >
                                Siap punya website yang rapi?
                            </h2>
                            <p class="mt-2 max-w-xl text-blue-50">
                                Mulai trial {{ trialDays }} hari sekarang. Tidak
                                perlu kartu kredit, dan data Anda tetap milik
                                Anda.
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <a href="/register">
                                <Button size="lg" variant="secondary">
                                    {{ landing.hero.primary_cta }}
                                </Button>
                            </a>
                            <a
                                v-if="whatsappUrl"
                                :href="whatsappUrl"
                                target="_blank"
                                rel="noopener"
                            >
                                <Button
                                    size="lg"
                                    variant="outline"
                                    class="border-white/40 bg-transparent text-white hover:bg-white/10"
                                >
                                    Hubungi via WhatsApp
                                </Button>
                            </a>
                            <a
                                v-else-if="landing.contact.email"
                                :href="`mailto:${landing.contact.email}`"
                            >
                                <Button
                                    size="lg"
                                    variant="outline"
                                    class="border-white/40 bg-transparent text-white hover:bg-white/10"
                                >
                                    Email kami
                                </Button>
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-slate-200">
            <div
                class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-8 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <p class="font-semibold text-slate-900">
                        {{ landing.brand.name }}
                    </p>
                    <p>{{ landing.brand.tagline }}</p>
                    <p v-if="landing.contact.address" class="mt-1">
                        {{ landing.contact.address }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <a href="/register" class="hover:text-slate-900">Daftar</a>
                    <a href="/login" class="hover:text-slate-900">Masuk</a>
                    <a href="/platform/login" class="hover:text-slate-900">
                        Login operator
                    </a>
                    <span>&copy; {{ new Date().getFullYear() }}</span>
                </div>
            </div>
        </footer>
    </div>
</template>
