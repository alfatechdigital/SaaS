<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { update as localeUpdate } from '@/routes/locale';

/**
 * Language switch for visitors who have no account yet (ADR-18, TBU B7).
 *
 * Posts to `POST /locale`, which only stores a cookie. It is intentionally not
 * shown inside a tenant's public page: there the tenant's language decides.
 */
const page = usePage();

const locales = computed(() => page.props.locales ?? []);
const current = computed(() => page.props.locale);

function switchTo(locale: string): void {
    if (locale === current.value) {
        return;
    }

    router.post(localeUpdate.url(), { locale }, { preserveScroll: true });
}
</script>

<template>
    <div
        v-if="locales.length > 1"
        class="flex items-center gap-1"
        data-test="guest-language-switcher"
    >
        <button
            v-for="option in locales"
            :key="option.value"
            type="button"
            :title="option.label"
            :aria-pressed="option.value === current"
            :data-test="`guest-locale-${option.value}`"
            :class="[
                'rounded-lg px-2 py-1 text-xs font-semibold transition-colors',
                option.value === current
                    ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
                    : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800',
            ]"
            @click="switchTo(option.value)"
        >
            {{ option.value.toUpperCase() }}
        </button>
    </div>
</template>
