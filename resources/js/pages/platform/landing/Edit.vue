<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { ExternalLink, Plus, Trash2 } from 'lucide-vue-next';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslations } from '@/composables/useTranslations';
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
    landing: Record<string, Landing>;
    locales: string[];
    icons: string[];
    previewUrl: string;
}>();

const { t } = useTranslations();

const activeLocale = ref(props.locales[0]);

function payloadFor(locale: string) {
    const page = props.landing[locale];

    return {
        locale,
        brand: { ...page.brand },
        hero: {
            badge: page.hero.badge ?? '',
            title: page.hero.title,
            subtitle: page.hero.subtitle,
            primary_cta: page.hero.primary_cta,
            secondary_cta: page.hero.secondary_cta ?? '',
        },
        about: { ...page.about },
        features: page.features.map((feature) => ({ ...feature })),
        faq: page.faq.map((item) => ({ ...item })),
        contact: {
            email: page.contact.email ?? '',
            whatsapp: page.contact.whatsapp ?? '',
            address: page.contact.address ?? '',
        },
        seo: { ...page.seo },
    };
}

const form = useForm(payloadFor(activeLocale.value));

/**
 * Each language has its own copy (TBU 5.9). Switching tabs reloads the fields from
 * that language only, so saving never carries one language's text into the other.
 */
function switchLocale(locale: string): void {
    activeLocale.value = locale;
    form.clearErrors();
    form.defaults(payloadFor(locale));
    form.reset();
}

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
                :title="t('Landing page')"
                :description="
                    t(
                        'The public page prospects see. Prices follow the plan catalogue and are not filled in here.',
                    )
                "
            />

            <a
                :href="previewUrl"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50"
            >
                <ExternalLink class="h-4 w-4" />
                {{ t('View landing') }}
            </a>
        </div>

        <div
            class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-white p-1.5 text-xs font-semibold dark:border-slate-800 dark:bg-slate-900"
        >
            <span class="px-2 text-slate-500 dark:text-slate-400">
                {{ t('Content language') }}
            </span>
            <button
                v-for="locale in props.locales"
                :key="locale"
                type="button"
                :data-test="`landing-locale-${locale}`"
                :class="[
                    'rounded-lg px-3 py-1.5 uppercase transition-colors',
                    activeLocale === locale
                        ? 'bg-[#1e40af] text-white'
                        : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800',
                ]"
                @click="switchLocale(locale)"
            >
                {{ locale }}
            </button>
        </div>

        <form class="grid gap-5" @submit.prevent="save">
            <section
                class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="font-semibold">{{ t('Identity') }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="brand-name">{{ t('Product name') }}</Label>
                        <Input id="brand-name" v-model="form.brand.name" />
                        <InputError :message="form.errors['brand.name']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="brand-tagline">{{ t('Tagline') }}</Label>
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
                        <Label for="hero-badge">{{ t('Small badge') }}</Label>
                        <Input
                            id="hero-badge"
                            v-model="form.hero.badge"
                            :placeholder="t('30-day Basic trial')"
                        />
                        <InputError :message="form.errors['hero.badge']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="hero-title">{{ t('Main headline') }}</Label>
                        <Input id="hero-title" v-model="form.hero.title" />
                        <InputError :message="form.errors['hero.title']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="hero-subtitle">{{ t('Subtitle') }}</Label>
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
                            <Label for="hero-primary">{{
                                t('Primary button')
                            }}</Label>
                            <Input
                                id="hero-primary"
                                v-model="form.hero.primary_cta"
                            />
                            <InputError
                                :message="form.errors['hero.primary_cta']"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="hero-secondary">{{
                                t('Secondary button')
                            }}</Label>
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
                    <h2 class="font-semibold">{{ t('Features') }}</h2>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="form.features.length >= 6"
                        @click="addFeature"
                    >
                        <Plus class="mr-1 h-4 w-4" />
                        {{ t('Add') }}
                    </Button>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    {{ t('Up to 6 feature cards.') }}
                </p>

                <InputError :message="form.errors.features" class="mt-2" />

                <div class="mt-4 grid gap-4">
                    <div
                        v-for="(feature, index) in form.features"
                        :key="index"
                        class="grid gap-3 rounded-xl border border-slate-200 p-4 sm:grid-cols-12 dark:border-slate-800"
                    >
                        <div class="grid gap-2 sm:col-span-3">
                            <Label :for="`feature-icon-${index}`">{{
                                t('Icon')
                            }}</Label>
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
                            <Label :for="`feature-title-${index}`">{{
                                t('Title')
                            }}</Label>
                            <Input
                                :id="`feature-title-${index}`"
                                v-model="feature.title"
                            />
                        </div>
                        <div class="grid gap-2 sm:col-span-4">
                            <Label :for="`feature-desc-${index}`">{{
                                t('Description')
                            }}</Label>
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
                                :aria-label="t('Remove feature')"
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
                <h2 class="font-semibold">{{ t('About') }}</h2>
                <div class="mt-4 grid gap-4">
                    <div class="grid gap-2">
                        <Label for="about-title">{{ t('Title') }}</Label>
                        <Input id="about-title" v-model="form.about.title" />
                        <InputError :message="form.errors['about.title']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="about-body">{{ t('Body') }}</Label>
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
                    <h2 class="font-semibold">{{ t('FAQ') }}</h2>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="form.faq.length >= 8"
                        @click="addFaq"
                    >
                        <Plus class="mr-1 h-4 w-4" />
                        {{ t('Add') }}
                    </Button>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    {{ t('Up to 8 questions.') }}
                </p>

                <div class="mt-4 grid gap-4">
                    <div
                        v-for="(item, index) in form.faq"
                        :key="index"
                        class="grid gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-800"
                    >
                        <div class="grid gap-2">
                            <Label :for="`faq-question-${index}`">{{
                                t('Question')
                            }}</Label>
                            <Input
                                :id="`faq-question-${index}`"
                                v-model="item.question"
                            />
                            <InputError
                                :message="form.errors[`faq.${index}.question`]"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label :for="`faq-answer-${index}`">{{
                                t('Answer')
                            }}</Label>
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
                                {{ t('Remove question') }}
                            </Button>
                        </div>
                    </div>
                </div>
            </section>

            <section
                class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="font-semibold">{{ t('Contact') }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div class="grid gap-2">
                        <Label for="contact-email">{{ t('Email') }}</Label>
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
                        <Label for="contact-address">{{ t('Address') }}</Label>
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
                        <Label for="seo-title">{{ t('Page title') }}</Label>
                        <Input id="seo-title" v-model="form.seo.title" />
                        <InputError :message="form.errors['seo.title']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="seo-description">{{
                            t('Description')
                        }}</Label>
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
                    {{ t('Reload') }}
                </a>
                <Button type="submit" :disabled="form.processing">
                    {{ t('Save landing') }}
                </Button>
            </div>
        </form>
    </div>
</template>
