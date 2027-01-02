<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TeamInvitationAlert from '@/components/TeamInvitationAlert.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslations } from '@/composables/useTranslations';
import { login } from '@/routes';
import { store } from '@/routes/register';
import type { TeamInvitationContext } from '@/types';

defineProps<{
    passwordRules: string;
    teamInvitation?: TeamInvitationContext | null;
}>();

const page = usePage();
const { t } = useTranslations();

// Optional "business type" choice (TBU C8). It only picks the vocabulary the
// new tenant sees; the tenant can change it later in Settings.
const industries = computed(() => page.props.industries ?? []);

defineOptions({
    layout: {
        title: 'Create an account',
        description: 'Enter your details below to create your account',
    },
});
</script>

<template>
    <Head :title="t('Register')" />

    <TeamInvitationAlert
        v-if="teamInvitation"
        :invitation="teamInvitation"
        action="Register"
    />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <input
                v-if="teamInvitation"
                type="hidden"
                name="invitation"
                :value="teamInvitation.code"
            />

            <div v-if="!teamInvitation" class="grid gap-2">
                <Label for="team_name">{{ t('Team name') }}</Label>
                <Input
                    id="team_name"
                    type="text"
                    required
                    :tabindex="1"
                    autocomplete="organization"
                    name="team_name"
                    :placeholder="t('Your company or organization')"
                />
                <InputError :message="errors.team_name" />
            </div>

            <div v-if="!teamInvitation" class="grid gap-2">
                <Label for="industry">
                    {{ t('Business type') }}
                    <span class="text-muted-foreground font-normal"
                        >({{ t('Optional') }})</span
                    >
                </Label>
                <select
                    id="industry"
                    name="industry"
                    :tabindex="2"
                    data-test="register-industry"
                    class="border-input h-9 w-full rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs"
                >
                    <option value="">{{ t('Not sure yet') }}</option>
                    <option
                        v-for="option in industries"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ t(option.label) }}
                    </option>
                </select>
                <InputError :message="errors.industry" />
                <p class="text-muted-foreground text-xs">
                    {{ t('You can change this later.') }}
                </p>
            </div>

            <div class="grid gap-2">
                <Label for="name">{{ t('Name') }}</Label>
                <Input
                    id="name"
                    type="text"
                    required
                    autofocus
                    :tabindex="2"
                    autocomplete="name"
                    name="name"
                    :placeholder="t('Full name')"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">{{ t('Email address') }}</Label>
                <Input
                    id="email"
                    type="email"
                    required
                    :tabindex="3"
                    autocomplete="email"
                    name="email"
                    placeholder="email@example.com"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">{{ t('Password') }}</Label>
                <PasswordInput
                    id="password"
                    required
                    :tabindex="4"
                    autocomplete="new-password"
                    name="password"
                    :placeholder="t('Password')"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">{{
                    t('Confirm password')
                }}</Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    :tabindex="5"
                    autocomplete="new-password"
                    name="password_confirmation"
                    :placeholder="t('Confirm password')"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="mt-2 w-full"
                tabindex="6"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                {{ t('Create account') }}
            </Button>
        </div>

        <div class="text-muted-foreground text-center text-sm">
            {{ t('Already have an account?') }}
            <TextLink
                :href="
                    teamInvitation
                        ? login.url({
                              query: {
                                  invitation: teamInvitation.code,
                              },
                          })
                        : login()
                "
                class="underline underline-offset-4"
                :tabindex="7"
                data-test="team-invitation-login-link"
            >
                {{ t('Log in') }}
            </TextLink>
        </div>
    </Form>
</template>
