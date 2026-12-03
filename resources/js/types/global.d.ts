declare global {
    interface Window {
        Native?: {
            on: (event: string, callback: (payload: unknown) => void) => void;
        };
        __translations: Record<string, Record<string, string>>;
    }
}

// Extend ImportMeta interface for Vite...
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

import type { CurrentActivity } from './activity';
import type { GeneralSettings, Project, Session } from './resources';

declare module '@inertiajs/core' {
    interface InertiaFlashData {
        success?: string;
        error?: string;
    }

    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            appVersion: string;
            updaterEnabled: boolean;
            environment: string;
            debug: boolean;
            display_timezone: string;
            display_locale: string;
            generalSettings: GeneralSettings;
            activeSession: Session | null;
            currentActivity: CurrentActivity[] | null;
            projects?: Project[];
            todayLastSessionEnd?: string | null;
            hotkeys: Array<{ value: string; label: string }>;
            [key: string]: unknown;
        };
    }
}
