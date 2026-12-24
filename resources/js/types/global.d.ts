import type { Auth } from '@/types/auth';
import type { Product } from '@/types/product';
import type { Team } from '@/types/teams';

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
            [key: string]: unknown;
        };
    }
}
