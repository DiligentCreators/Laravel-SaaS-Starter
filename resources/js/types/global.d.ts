import type { Auth } from '@/types/auth';
import type { Product } from '@/types/product';
import type { Team } from '@/types/teams';
import type { SharedTheme } from '@/types/theme';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            product: Product;
            moduleFlags: Product['modules'];
            central?: {
                prefix: string;
                url: string;
                routingMode: 'path' | 'path_prefixed' | 'subdomain' | 'custom';
            };
            auth: Auth;
            sidebarOpen: boolean;
            currentTeam: Team | null;
            teams: Team[];
            unreadNotifications: number;
            isPlatformAdmin: boolean;
            impersonating: boolean;
            webPush: {
                enabled: boolean;
                publicKey: string | null;
                ready: boolean;
            };
            theme: SharedTheme;
            app: {
                logoUrl: string | null;
                logoDarkUrl: string | null;
                faviconUrl: string;
            };
            shell: 'central' | 'tenant' | 'public';
            navigation: {
                shell: 'central' | 'tenant' | 'public';
                showWorkspaceSwitcher: boolean;
                isPlatformAdmin?: boolean;
            };
            [key: string]: unknown;
        };
    }
}
