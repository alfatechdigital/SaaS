import type { Auth } from '@/types/auth';
import type { Team, TeamPermissions } from '@/types/teams';

// Extend ImportMeta interface for Vite...
declare global {
    interface Window {
        gtag?: (...args: unknown[]) => void;
    }
}

declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            currentTeam: Team | null;
            teamPermissions: TeamPermissions | null;
            features: string[];
            limits: Record<string, number>;
            plan: { code: string; name: string } | null;
            locale: string;
            locales: Array<{ value: string; label: string }>;
            prefs: {
                locale: string;
                currency: string;
                timezone: string;
            } | null;
            terms: Record<string, string>;
            industry: string | null;
            industries: Array<{ value: string; label: string }>;
            teams: Team[];
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
