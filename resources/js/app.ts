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

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();

// SPA navigation di Inertia tidak me-reload halaman, jadi page_view harus
// dikirim manual tiap pindah route. Tanpa ID (GA belum diisi) blok ini no-op.
const gaId = document.querySelector<HTMLMetaElement>('meta[name="ga-id"]')?.content;

if (gaId) {
    router.on('navigate', (event) => {
        window.gtag?.('config', gaId, { page_path: event.detail.page.url });
    });
}
