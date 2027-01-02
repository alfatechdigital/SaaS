<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Building2, LogOut } from '@lucide/vue';
import { computed } from 'vue';
import { Toaster } from '@/components/ui/sonner';
import { useTranslations } from '@/composables/useTranslations';
import { logout } from '@/routes';
import { edit as landingEdit } from '@/routes/platform/landing';
import { index as plansIndex } from '@/routes/platform/plans';
import { index as tenantsIndex } from '@/routes/platform/tenants';

const page = usePage();

const { t } = useTranslations();
const user = computed(() => page.props.auth.user);

const navItems = computed(() => [
    {
        label: t('Tenants'),
        href: tenantsIndex(),
        active: page.url.startsWith('/platform/tenants'),
    },
    {
        label: t('Plans'),
        href: plansIndex(),
        active: page.url.startsWith('/platform/plans'),
    },
    {
        label: t('Landing'),
        href: landingEdit(),
        active: page.url.startsWith('/platform/landing'),
    },
]);
</script>

<template>
    <div
        class="min-h-screen bg-slate-100 text-slate-900 dark:bg-slate-950 dark:text-slate-100"
    >
        <header
            class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
        >
            <div
                class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-gradient-to-tr from-[#1e40af] to-[#006398] text-white"
                    >
                        <Building2 class="h-5 w-5" />
                    </div>
                    <div class="flex min-w-0 flex-col">
                        <span class="text-sm leading-tight font-bold">
                            {{ t('SaaS dashboard') }}
                        </span>
                        <span
                            class="truncate text-xs text-slate-500 dark:text-slate-400"
                        >
                            {{ t('Platform operator — separate from tenants') }}
                        </span>
                    </div>
                </div>

                <nav class="flex items-center gap-1">
                    <Link
                        v-for="item in navItems"
                        :key="item.label"
                        :href="item.href"
                        class="rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                        :class="
                            item.active
                                ? 'bg-blue-50 font-bold text-blue-700 dark:bg-blue-950/60 dark:text-blue-300'
                                : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'
                        "
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="flex items-center gap-3">
                    <div
                        class="hidden flex-col items-end leading-tight sm:flex"
                    >
                        <span
                            class="text-xs font-semibold text-slate-700 dark:text-slate-200"
                        >
                            {{ user?.name }}
                        </span>
                        <span
                            class="text-[11px] text-slate-500 dark:text-slate-400"
                        >
                            {{ user?.email }}
                        </span>
                    </div>
                    <Link
                        :href="logout()"
                        method="post"
                        as="button"
                        class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <LogOut class="h-4 w-4" />
                        {{ t('Sign out') }}
                    </Link>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-8">
            <slot />
        </main>

        <Toaster />
    </div>
</template>
