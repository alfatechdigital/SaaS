<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PlanCard from '@/components/platform/PlanCard.vue';
import { useTranslations } from '@/composables/useTranslations';
import type { PlatformPlanRow } from '@/types/billing';

/**
 * Plan catalogue for the platform operator (F-8, B-2 tugas 26 Nov).
 *
 * Prices and descriptions are editable because they live in the `plans` table;
 * features and quotas are shown read-only because entitlement reads
 * `config/plans.php` (ADR-14, D-06). `PlanSeeder` still copies config into the
 * table, so re-running it overwrites manual price edits — the page warns instead
 * of hiding that.
 */
defineProps<{
    plans: PlatformPlanRow[];
}>();

const { t } = useTranslations();
</script>

<template>
    <Head :title="t('Plans')" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ t('Subscription plans') }}
            </h1>
            <p
                class="mt-1 max-w-3xl text-sm text-slate-600 dark:text-slate-400"
            >
                {{
                    t(
                        'Prices and availability can be edited here. Features and quotas still come from config/plans.php (ADR-14, D-06), so changes to the plan contract still need a deploy.',
                    )
                }}
            </p>
            <p
                class="mt-3 rounded-xl bg-amber-50 p-3 text-xs text-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
            >
                {{
                    t(
                        'php artisan db:seed --class=PlanSeeder copies the prices from config again and overwrites manual changes made on this page.',
                    )
                }}
            </p>
        </div>

        <PlanCard v-for="plan in plans" :key="plan.id" :plan="plan" />
    </div>
</template>
