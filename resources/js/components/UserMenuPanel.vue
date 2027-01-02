<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { logout } from '@/routes';
import { update as profileLocaleUpdate } from '@/routes/profile/locale';
import { edit as profileEdit } from '@/routes/profile';
import { edit as securityEdit } from '@/routes/security';
import { index as teamIndex } from '@/routes/team';
import { useFeatures } from '@/composables/useFeatures';
import { useTranslations } from '@/composables/useTranslations';
import type { Team, User } from '@/types';

/**
 * Contents of the account dropdown, shared by the sidebar and the top navbar.
 *
 * Both components already had a `showUserMenu` / `showUserDropdown` ref and a
 * click handler, but never rendered a menu — clicking the avatar did nothing.
 * The starter kit shipped this menu inside `UserMenuContent.vue`, which only the
 * starter kit layouts use, so the Alfatech shell had none.
 */
type Props = {
    user: User | null;
    team?: Team | null;
};

const props = defineProps<Props>();

const page = usePage();
const { limit } = useFeatures();
const { t } = useTranslations();

const locales = computed(() => page.props.locales ?? []);
const currentLocale = computed(() => page.props.locale);

// The user's own override; `null` means "follow the tenant default".
const userLocale = computed(
    () => (page.props.auth.user?.locale as string | null | undefined) ?? null,
);

function setLocale(locale: string | null): void {
    router.patch(
        profileLocaleUpdate.url(),
        { locale },
        { preserveScroll: true, preserveState: true },
    );
}

// Link into the tenant shell's team page; only meaningful while the user has an
// active team and the plan allows more than one user (F-7).
const teamHref = computed(() =>
    props.team && (limit('users') ?? 0) > 1
        ? teamIndex.url({ current_team: props.team.slug })
        : null,
);

const handleLogout = () => {
    router.flushAll();
};
</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex flex-col px-1 py-1.5 text-left text-sm">
            <span class="truncate font-medium">{{
                user?.name ?? t('Guest')
            }}</span>
            <span class="text-muted-foreground truncate text-xs">
                {{ user?.email }}
            </span>
            <span v-if="team" class="text-muted-foreground truncate text-xs">
                {{ team.name }}
            </span>
        </div>
    </DropdownMenuLabel>

    <DropdownMenuSeparator />

    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link
                class="block w-full cursor-pointer"
                :href="profileEdit()"
                prefetch
            >
                <span class="material-symbols-outlined mr-2 text-[18px]"
                    >person</span
                >
                {{ t('My profile') }}
            </Link>
        </DropdownMenuItem>

        <DropdownMenuItem :as-child="true">
            <Link
                class="block w-full cursor-pointer"
                :href="securityEdit()"
                prefetch
            >
                <span class="material-symbols-outlined mr-2 text-[18px]"
                    >lock</span
                >
                {{ t('Security & passkeys') }}
            </Link>
        </DropdownMenuItem>

        <DropdownMenuItem v-if="teamHref" :as-child="true">
            <Link class="block w-full cursor-pointer" :href="teamHref" prefetch>
                <span class="material-symbols-outlined mr-2 text-[18px]"
                    >group</span
                >
                {{ t(page.props.terms.member ?? 'Team') }}
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>

    <template v-if="locales.length > 1">
        <DropdownMenuSeparator />

        <DropdownMenuLabel class="text-muted-foreground text-xs font-semibold">
            {{ t('Language') }}
        </DropdownMenuLabel>

        <DropdownMenuGroup>
            <DropdownMenuItem
                v-for="option in locales"
                :key="option.value"
                :as-child="true"
            >
                <button
                    type="button"
                    class="block w-full cursor-pointer text-left"
                    :data-test="`locale-${option.value}`"
                    @click="setLocale(option.value)"
                >
                    <span class="material-symbols-outlined mr-2 text-[18px]">
                        {{
                            option.value === currentLocale
                                ? 'check_circle'
                                : 'language'
                        }}
                    </span>
                    {{ option.label }}
                </button>
            </DropdownMenuItem>

            <DropdownMenuItem v-if="userLocale" :as-child="true">
                <button
                    type="button"
                    class="block w-full cursor-pointer text-left"
                    data-test="locale-follow-tenant"
                    @click="setLocale(null)"
                >
                    <span class="material-symbols-outlined mr-2 text-[18px]"
                        >restart_alt</span
                    >
                    {{ t('Use tenant language') }}
                </button>
            </DropdownMenuItem>
        </DropdownMenuGroup>
    </template>

    <DropdownMenuSeparator />

    <DropdownMenuItem :as-child="true">
        <Link
            class="block w-full cursor-pointer"
            :href="logout()"
            as="button"
            data-test="logout-button"
            @click="handleLogout"
        >
            <span class="material-symbols-outlined mr-2 text-[18px]"
                >logout</span
            >
            {{ t('Log out') }}
        </Link>
    </DropdownMenuItem>
</template>
