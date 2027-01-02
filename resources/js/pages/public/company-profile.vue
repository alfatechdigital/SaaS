<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import type { Component } from 'vue';
import {
    computed,
    defineAsyncComponent,
    onBeforeUnmount,
    onMounted,
} from 'vue';
import { trackEvent } from '@/lib/analytics';
import type { CompanyProfile, PortfolioItem, PublicPageMeta } from '@/types';
import Klasik from './templates/Klasik.vue';

/**
 * Public page shell: one URL, one set of data, three presentations.
 *
 * The template is a tenant preference (`teams.settings.public_template`). Only the
 * chosen layout is loaded — Klasik is the default and stays eager, the others are
 * split into their own chunk — so switching templates never changes the data or
 * the SEO contract owned by the controller.
 */
const Modern = defineAsyncComponent(() => import('./templates/Modern.vue'));
const Editorial = defineAsyncComponent(
    () => import('./templates/Editorial.vue'),
);
const Netral = defineAsyncComponent(() => import('./templates/Netral.vue'));

const props = defineProps<{
    team: { name: string; slug: string };
    profile: CompanyProfile | null;
    portfolio: PortfolioItem[];
    meta: PublicPageMeta;
    /** JSON-LD script, injected by the server through Inertia's `serverHead`. */
    seoHead: string[];
    template: string;
}>();

const templates: Record<string, Component> = {
    klasik: Klasik,
    modern: Modern,
    editorial: Editorial,
    netral: Netral,
};

const activeTemplate = computed<Component>(
    () => templates[props.template] ?? Klasik,
);

/**
 * Klik kanal kontak = sinyal konversi paling berharga di halaman publik.
 *
 * Tautan `mailto:`/`tel:`/WhatsApp tersebar di empat template (header, hero,
 * footer, seksi kontak), jadi dideteksi satu listener terdelegasi di sini
 * daripada memasang handler di belasan anchor yang bisa lupa diperbarui saat
 * template baru ditambah.
 */
const CONTACT_CLICK_EVENTS: {
    match: (href: string) => boolean;
    event: string;
}[] = [
    {
        match: (href) => href.startsWith('mailto:'),
        event: 'email_click',
    },
    {
        match: (href) => href.startsWith('tel:'),
        event: 'phone_click',
    },
    {
        match: (href) =>
            href.includes('wa.me/') ||
            href.includes('api.whatsapp.com') ||
            href.includes('web.whatsapp.com'),
        event: 'whatsapp_click',
    },
];

function handleDocumentClick(event: MouseEvent): void {
    const target = event.target;

    if (!(target instanceof Element)) {
        return;
    }

    const link = target.closest('a[href]');

    if (!(link instanceof HTMLAnchorElement)) {
        return;
    }

    const href = link.getAttribute('href') ?? '';
    const matched = CONTACT_CLICK_EVENTS.find((candidate) =>
        candidate.match(href),
    );

    if (matched) {
        trackEvent(matched.event);
    }
}

onMounted(() => document.addEventListener('click', handleDocumentClick));
onBeforeUnmount(() =>
    document.removeEventListener('click', handleDocumentClick),
);
</script>

<template>
    <Head :title="meta.title">
        <meta
            head-key="description"
            name="description"
            :content="meta.description"
        />
        <link head-key="canonical" rel="canonical" :href="meta.canonical" />

        <meta head-key="og:type" property="og:type" :content="meta.og.type" />
        <meta
            head-key="og:site_name"
            property="og:site_name"
            :content="meta.og.siteName"
        />
        <meta
            head-key="og:title"
            property="og:title"
            :content="meta.og.title"
        />
        <meta
            head-key="og:description"
            property="og:description"
            :content="meta.og.description"
        />
        <meta head-key="og:url" property="og:url" :content="meta.og.url" />
        <meta
            head-key="og:locale"
            property="og:locale"
            :content="meta.og.locale"
        />
        <meta
            v-if="meta.og.image"
            head-key="og:image"
            property="og:image"
            :content="meta.og.image"
        />

        <meta
            head-key="twitter:card"
            name="twitter:card"
            :content="meta.twitter.card"
        />
        <meta
            head-key="twitter:title"
            name="twitter:title"
            :content="meta.twitter.title"
        />
        <meta
            head-key="twitter:description"
            name="twitter:description"
            :content="meta.twitter.description"
        />
        <meta
            v-if="meta.twitter.image"
            head-key="twitter:image"
            name="twitter:image"
            :content="meta.twitter.image"
        />
    </Head>

    <component
        :is="activeTemplate"
        :team="team"
        :profile="profile"
        :portfolio="portfolio"
    />
</template>
