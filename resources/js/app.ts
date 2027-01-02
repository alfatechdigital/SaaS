import { pageTitle, resolveLayout } from '@/app-config';
import { initializeTheme } from '@/composables/useAppearance';
import { initializeFlashToast } from '@/lib/flashToast';
import { createInertiaApp, router } from '@inertiajs/vue3';

void createInertiaApp({
    title: pageTitle,
    layout: resolveLayout,
    // Raw `<head>` markup supplied by the server (the JSON-LD block). A Vue
    // template cannot contain a `<script>` — the compiler rejects it — so the
    // controller sends finished HTML and Inertia merges it with the `<Head>`
    // output of the page. See `App\Support\PublicPageSeo::head()`.
    serverHead: 'seoHead',
    progress: {
        color: '#4B5563',
    },
});

// The `<html lang>` attribute is rendered by the server, but a language switch
// swaps the `locale` prop without a full reload (ADR-18, TBU 5.13). Keep the
// document attribute in step with the prop so screen readers and search engines
// read the same language the page is rendered in.
router.on('success', (event) => {
    const locale = event.detail.page.props.locale;

    if (typeof locale === 'string' && locale !== '') {
        document.documentElement.lang = locale;
    }
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();

// Page view saat pindah route SPA (Inertia memakai history.pushState) sudah
// dicatat otomatis oleh enhanced measurement GA4 — "Page changes based on
// browser history events", default aktif di setiap data stream. Jangan kirim
// `page_view` manual di sini: hasilnya dobel, dan listener bawaan GA tidak bisa
// dimatikan dari sisi klien. ID tag-nya sendiri disuntikkan server lewat
// `meta[name="ga-id"]` + `gtag('config')` di resources/views/app.blade.php.
