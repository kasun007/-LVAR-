import type { Auth } from '@/types/auth';
import type { Announcement, BagSummary, StoreProps } from '@/types/store';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            store: StoreProps;
            announcement: Announcement | null;
            bag: BagSummary;
            auth: Auth;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
