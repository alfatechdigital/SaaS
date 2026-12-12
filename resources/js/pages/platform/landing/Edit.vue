<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ExternalLink, Plus, Trash2 } from 'lucide-vue-next';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit, update } from '@/routes/platform/landing';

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

const props = defineProps<{
    landing: Landing;
    icons: string[];
    previewUrl: string;
}>();

const form = useForm({
    brand: { ...props.landing.brand },
    hero: {
        badge: props.landing.hero.badge ?? '',
        title: props.landing.hero.title,
        subtitle: props.landing.hero.subtitle,
        primary_cta: props.landing.hero.primary_cta,
        secondary_cta: props.landing.hero.secondary_cta ?? '',
    },
    about: { ...props.landing.about },
    features: props.landing.features.map((feature) => ({ ...feature })),
    faq: props.landing.faq.map((item) => ({ ...item })),
    contact: {
        email: props.landing.contact.email ?? '',
        whatsapp: props.landing.contact.whatsapp ?? '',
        address: props.landing.contact.address ?? '',
    },
    seo: { ...props.landing.seo },
});

const addFeature = (): void => {
    if (form.features.length < 6) {
        form.features.push({ icon: 'sparkles', title: '', description: '' });
    }
};

const removeFeature = (index: number): void => {
    form.features.splice(index, 1);
};

const addFaq = (): void => {
    if (form.faq.length < 8) {
        form.faq.push({ question: '', answer: '' });
    }
};

const removeFaq = (index: number): void => {
    form.faq.splice(index, 1);
};

const save = (): void => {
    form.put(update().url);
};
</script>

<template>
    <Head title="Landing page" />

    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <Heading
                title="Landing page"
                description="Isi halaman publik yang dilihat calon pelanggan. Harga mengikuti katalog paket, bukan diisi di sini."
            />

            <a
                :href="previewUrl"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50"
            >
                <ExternalLink class="h-4 w-4" />
                Lihat landing
            </a>
        </div>

        <form class="grid gap-5" @submit.prevent="save">
            <section
                class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="font-semibold">Identitas</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="brand-name">Nama produk</Label>
                        <Input id="brand-name" v-model="form.brand.name" />
                        <InputError :message="form.errors['brand.name']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="brand-tagline">Tagline</Label>
                        <Input
                            id="brand-tagline"
                            v-model="form.brand.tagline"
                        />
                        <InputError :message="form.errors['brand.tagline']" />
                    </div>
                </div>
            </section>

            <section
                class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="font-semibold">Hero</h2>
                <div class="mt-4 grid gap-4">
                    <div class="grid gap-2">
                        <Label for="hero-badge">Badge kecil</Label>
                        <Input
                            id="hero-badge"
                            v-model="form.hero.badge"
                            placeholder="Trial Basic 30 hari"
                        />
                        <InputError :message="form.errors['hero.badge']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="hero-title">Judul utama</Label>
                        <Input id="hero-title" v-model="form.hero.title" />
                        <InputError :message="form.errors['hero.title']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="hero-subtitle">Subjudul</Label>
                        <textarea
                            id="hero-subtitle"
                            v-model="form.hero.subtitle"
                            rows="3"
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        />
                        <InputError :message="form.errors['hero.subtitle']" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="hero-primary">Tombol utama</Label>
                            <Input
                                id="hero-primary"
                                v-model="form.hero.primary_cta"
                            />
                            <InputError
                                :message="form.errors['hero.primary_cta']"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="hero-secondary">Tombol kedua</Label>
                            <Input
                                id="hero-secondary"
                                v-model="form.hero.secondary_cta"
                            />
                            <InputError
                                :message="form.errors['hero.secondary_cta']"
                            />
                        </div>
                    </div>
                </div>
            </section>

            <section
                class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-semibold">Fitur</h2>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="form.features.length >= 6"
                        @click="addFeature"
                    >
                        <Plus class="mr-1 h-4 w-4" />
                        Tambah
                    </Button>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    Maksimal 6 kartu fitur.
                </p>

                <InputError :message="form.errors.features" class="mt-2" />

                <div class="mt-4 grid gap-4">
                    <div
                        v-for="(feature, index) in form.features"
                        :key="index"
                        class="grid gap-3 rounded-xl border border-slate-200 p-4 sm:grid-cols-12 dark:border-slate-800"
                    >
                        <div class="grid gap-2 sm:col-span-3">
                            <Label :for="`feature-icon-${index}`">Ikon</Label>
                            <select
                                :id="`feature-icon-${index}`"
                                v-model="feature.icon"
                                class="h-9 rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                            >
                                <option
                                    v-for="icon in icons"
                                    :key="icon"
                                    :value="icon"
                                >
                                    {{ icon }}
                                </option>
                            </select>
                        </div>
                        <div class="grid gap-2 sm:col-span-4">
                            <Label :for="`feature-title-${index}`">Judul</Label>
                            <Input
                                :id="`feature-title-${index}`"
                                v-model="feature.title"
                            />
                        </div>
                        <div class="grid gap-2 sm:col-span-4">
                            <Label :for="`feature-desc-${index}`"
                                >Deskripsi</Label
                            >
                            <Input
                                :id="`feature-desc-${index}`"
                                v-model="feature.description"
                            />
                        </div>
                        <div class="flex items-end sm:col-span-1">
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :disabled="form.features.length <= 1"
                                aria-label="Hapus fitur"
                                @click="removeFeature(index)"
                            >
                                <Trash2 class="h-4 w-4 text-red-600" />
                            </Button>
                        </div>

                        <InputError
                            :message="form.errors[`features.${index}.icon`]"
                            class="sm:col-span-3"
                        />
                        <InputError
                            :message="form.errors[`features.${index}.title`]"
                            class="sm:col-span-4"
                        />
                        <InputError
                            :message="
                                form.errors[`features.${index}.description`]
                            "
                            class="sm:col-span-4"
                        />
                    </div>
                </div>
            </section>

            <section
                class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="font-semibold">Tentang</h2>
                <div class="mt-4 grid gap-4">
                    <div class="grid gap-2">
                        <Label for="about-title">Judul</Label>
                        <Input id="about-title" v-model="form.about.title" />
                        <InputError :message="form.errors['about.title']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="about-body">Isi</Label>
                        <textarea
                            id="about-body"
                            v-model="form.about.body"
                            rows="5"
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        />
                        <InputError :message="form.errors['about.body']" />
                    </div>
                </div>
            </section>

            <section
                class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-semibold">FAQ</h2>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="form.faq.length >= 8"
                        @click="addFaq"
                    >
                        <Plus class="mr-1 h-4 w-4" />
                        Tambah
                    </Button>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    Maksimal 8 pertanyaan.
                </p>

                <div class="mt-4 grid gap-4">
                    <div
                        v-for="(item, index) in form.faq"
                        :key="index"
                        class="grid gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800"
                    >
                        <div class="grid gap-2">
                            <Label :for="`faq-question-${index}`"
                                >Pertanyaan</Label
                            >
                            <Input
                                :id="`faq-question-${index}`"
                                v-model="item.question"
                            />
                            <InputError
                                :message="form.errors[`faq.${index}.question`]"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label :for="`faq-answer-${index}`">Jawaban</Label>
                            <textarea
                                :id="`faq-answer-${index}`"
                                v-model="item.answer"
                                rows="3"
                                class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                            />
                            <InputError
                                :message="form.errors[`faq.${index}.answer`]"
                            />
                        </div>
                        <div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="removeFaq(index)"
                            >
                                <Trash2 class="mr-1 h-4 w-4 text-red-600" />
                                Hapus pertanyaan
                            </Button>
                        </div>
                    </div>
                </div>
            </section>

            <section
                class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="font-semibold">Kontak</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="contact-email">Email</Label>
                        <Input
                            id="contact-email"
                            v-model="form.contact.email"
                            type="email"
                        />
                        <InputError :message="form.errors['contact.email']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="contact-whatsapp">WhatsApp</Label>
                        <Input
                            id="contact-whatsapp"
                            v-model="form.contact.whatsapp"
                            placeholder="62812..."
                        />
                        <InputError
                            :message="form.errors['contact.whatsapp']"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="contact-address">Alamat</Label>
                        <Input
                            id="contact-address"
                            v-model="form.contact.address"
                        />
                        <InputError :message="form.errors['contact.address']" />
                    </div>
                </div>
            </section>

            <section
                class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="font-semibold">SEO</h2>
                <div class="mt-4 grid gap-4">
                    <div class="grid gap-2">
                        <Label for="seo-title">Judul halaman</Label>
                        <Input id="seo-title" v-model="form.seo.title" />
                        <InputError :message="form.errors['seo.title']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="seo-description">Deskripsi</Label>
                        <textarea
                            id="seo-description"
                            v-model="form.seo.description"
                            rows="3"
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        />
                        <InputError :message="form.errors['seo.description']" />
                    </div>
                </div>
            </section>

            <div class="flex items-center justify-end gap-3">
                <a
                    :href="edit().url"
                    class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                >
                    Muat ulang
                </a>
                <Button type="submit" :disabled="form.processing">
                    Simpan landing
                </Button>
            </div>
        </form>
    </div>
</template>
