<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Building2, ShieldCheck } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslations } from '@/composables/useTranslations';
import { store } from '@/routes/login';

defineProps<{
    status?: string;
}>();

const { t } = useTranslations();
</script>

<template>
    <Head :title="t('Operator login')" />

    <div
        class="relative flex min-h-screen items-center justify-center bg-slate-100 px-4 py-12 text-slate-900"
    >
        <div class="absolute top-4 right-4">
            <LanguageSwitcher />
        </div>

        <div class="w-full max-w-md">
            <div class="mb-6 flex flex-col items-center text-center">
                <span
                    class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-tr from-[#1e40af] to-[#006398] text-white"
                >
                    <Building2 class="h-6 w-6" />
                </span>
                <h1 class="mt-4 text-xl font-bold">
                    {{ t('SaaS dashboard') }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{
                        t(
                            'This page is for platform operators only. Tenant accounts sign in on the main page.',
                        )
                    }}
                </p>
            </div>

            <div
                class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
            >
                <div
                    v-if="status"
                    class="mb-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-700"
                >
                    {{ status }}
                </div>

                <Form
                    v-bind="store.form()"
                    :reset-on-success="['password']"
                    v-slot="{ errors, processing }"
                    class="grid gap-4"
                >
                    <div class="grid gap-2">
                        <Label for="email">{{ t('Operator email') }}</Label>
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            required
                            autofocus
                            autocomplete="email"
                            placeholder="operator@example.com"
                        />
                        <InputError :message="errors.email" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="password">{{ t('Password') }}</Label>
                        <PasswordInput
                            id="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            :placeholder="t('Password')"
                        />
                        <InputError :message="errors.password" />
                    </div>

                    <Button
                        type="submit"
                        class="mt-1 w-full"
                        :disabled="processing"
                    >
                        <Spinner v-if="processing" />
                        {{ t('Sign in to the SaaS dashboard') }}
                    </Button>
                </Form>

                <p
                    class="mt-5 flex items-start gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500"
                >
                    <ShieldCheck class="mt-0.5 h-4 w-4 flex-shrink-0" />
                    {{
                        t(
                            'Only accounts with platform access can sign in here. Tenant accounts are rejected and redirected.',
                        )
                    }}
                </p>
            </div>

            <p class="mt-4 text-center text-sm text-slate-500">
                <a href="/" class="underline underline-offset-4">{{
                    t('Back to the site')
                }}</a>
            </p>
        </div>
    </div>
</template>
