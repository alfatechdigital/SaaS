import type { PermissionKey } from '@/composables/usePermission';
import { dashboard } from '@/routes';
import { index as activityLogsIndex } from '@/routes/activity-logs';
import { show as billingShow } from '@/routes/billing';
import { edit as companyProfileEdit } from '@/routes/company-profile';
import { index as contentsIndex } from '@/routes/contents';
import { index as customerInvoicesIndex } from '@/routes/customer-invoices';
import { index as leadsIndex } from '@/routes/leads';
import { index as portfolioIndex } from '@/routes/portfolio';
import { edit as profileEdit } from '@/routes/profile';
import { index as projectsIndex } from '@/routes/projects';
import { index as settingsIndex } from '@/routes/settings';
import { index as teamIndex } from '@/routes/team';
import { index as transactionsIndex } from '@/routes/transactions';
import { edit as whatsappEdit } from '@/routes/whatsapp';

/**
 * One definition per module, shared by the sidebar, the top-nav quick jump and
 * the page header (ADR-18, TBU B1).
 *
 * The list used to exist three times — `Sidebar.vue`, `TopNavbar.vue` and
 * `AdminLayout.vue` — with labels that already disagreed ("Tim" vs "Kelola
 * Tim"). Every surface now reads this file, so adding a module or renaming a
 * label is a one-line change.
 *
 * `labelKey` is the English dictionary key. `termSlot` names the industry preset
 * slot that may override it (TBU Tahap C); until the preset ships, the label is
 * always `labelKey`.
 */
export interface ModuleDefinition {
    key: string;
    labelKey: string;
    termSlot?: string;
    icon: string;
    /** URL prefix inside the tenant shell, used to resolve the active module. */
    path?: string;
    href: (teamSlug: string) => string;
    feature?: string;
    permission?: PermissionKey;
    requiresMultiUser?: boolean;
    exact?: boolean;
    sidebar?: boolean;
    quickNav?: boolean;
}

export const MODULES: ModuleDefinition[] = [
    {
        key: 'dashboard',
        labelKey: 'Dashboard',
        icon: 'dashboard',
        path: 'dashboard',
        href: (slug) => dashboard.url({ current_team: slug }),
        exact: true,
        sidebar: true,
        quickNav: true,
    },
    {
        key: 'projects',
        labelKey: 'Projects',
        termSlot: 'project',
        icon: 'folder_open',
        path: 'projects',
        href: (slug) => projectsIndex.url({ current_team: slug }),
        feature: 'project_management',
        sidebar: true,
        quickNav: true,
    },
    {
        key: 'leads',
        labelKey: 'Leads / CRM',
        termSlot: 'lead',
        icon: 'group',
        path: 'leads',
        href: (slug) => leadsIndex.url({ current_team: slug }),
        permission: 'canManageLeads',
        feature: 'lead_management',
        sidebar: true,
        quickNav: true,
    },
    {
        key: 'profile',
        labelKey: 'Company profile',
        termSlot: 'profile',
        icon: 'apartment',
        path: 'company-profile',
        href: (slug) => companyProfileEdit.url({ current_team: slug }),
        permission: 'canManageCompanyProfile',
        feature: 'company_profile',
        sidebar: true,
        quickNav: true,
    },
    {
        key: 'portfolio',
        labelKey: 'Portfolio',
        termSlot: 'portfolio',
        icon: 'work',
        path: 'portfolio',
        href: (slug) => portfolioIndex.url({ current_team: slug }),
        permission: 'canManagePortfolio',
        feature: 'company_profile',
        sidebar: true,
        quickNav: true,
    },
    {
        key: 'contents',
        labelKey: 'Social content',
        termSlot: 'content',
        icon: 'share',
        path: 'contents',
        href: (slug) => contentsIndex.url({ current_team: slug }),
        permission: 'canManageContent',
        feature: 'content_planner',
        sidebar: true,
        quickNav: true,
    },
    {
        key: 'finance',
        labelKey: 'Finance',
        termSlot: 'finance',
        icon: 'account_balance_wallet',
        path: 'transactions',
        href: (slug) => transactionsIndex.url({ current_team: slug }),
        permission: 'canManageFinance',
        feature: 'finance',
        sidebar: true,
        quickNav: true,
    },
    {
        key: 'invoices',
        labelKey: 'Invoices',
        termSlot: 'invoice',
        icon: 'receipt_long',
        path: 'customer-invoices',
        href: (slug) => customerInvoicesIndex.url({ current_team: slug }),
        permission: 'canManageInvoices',
        feature: 'payment_gateway',
        sidebar: true,
        quickNav: true,
    },
    {
        key: 'activity',
        labelKey: 'Activity log',
        icon: 'history',
        path: 'activity-logs',
        href: (slug) => activityLogsIndex.url({ current_team: slug }),
        permission: 'canViewActivityLog',
        sidebar: true,
        quickNav: true,
    },
    {
        key: 'team',
        labelKey: 'Team',
        termSlot: 'member',
        icon: 'how_to_reg',
        path: 'team',
        href: (slug) => teamIndex.url({ current_team: slug }),
        permission: 'canCreateInvitation',
        requiresMultiUser: true,
        sidebar: true,
        quickNav: true,
    },
    {
        key: 'settings',
        labelKey: 'Settings',
        icon: 'settings',
        path: 'settings',
        href: (slug) => settingsIndex.url({ current_team: slug }),
        sidebar: true,
    },
    {
        key: 'billing',
        labelKey: 'My plan',
        icon: 'workspace_premium',
        path: 'settings/billing',
        href: (slug) => billingShow.url({ current_team: slug }),
        sidebar: true,
        quickNav: true,
    },
    {
        key: 'whatsapp',
        labelKey: 'WhatsApp',
        icon: 'chat',
        href: (slug) => whatsappEdit.url({ current_team: slug }),
        quickNav: true,
    },
    {
        key: 'account',
        labelKey: 'My profile',
        icon: 'person',
        href: () => profileEdit().url,
        quickNav: true,
    },
];

/**
 * Resolve a module's visible label.
 *
 * `terms` comes from the tenant's industry preset (Tahap C) and holds English
 * dictionary keys, not finished text — so the override is translated with the
 * same `t()` as every other label.
 */
export function moduleLabel(
    module: ModuleDefinition,
    t: (key: string) => string,
    terms: Record<string, string> = {},
): string {
    const override = module.termSlot ? terms[module.termSlot] : undefined;

    return t(override ?? module.labelKey);
}

/**
 * The module a tenant page belongs to, matched by its URL prefix.
 *
 * Longest match wins, so `/alfatech/settings/billing` reports "My plan" rather
 * than "Settings" — which is also why the sidebar highlights the deeper entry.
 */
export function moduleForPath(
    url: string,
    teamSlug: string,
): ModuleDefinition | null {
    const path = url.split('?')[0] ?? '';
    let best: ModuleDefinition | null = null;

    for (const module of MODULES) {
        if (!module.path) {
            continue;
        }

        const base = teamSlug ? `/${teamSlug}/` : '/';

        if (!path.startsWith(`${base}${module.path}`)) {
            continue;
        }

        if (!best || module.path.length > (best.path?.length ?? 0)) {
            best = module;
        }
    }

    return best;
}
