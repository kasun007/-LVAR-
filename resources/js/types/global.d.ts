import type { Auth } from '@/types/auth';
import type { AddedToBag, Announcement, Bag, StoreProps } from '@/types/store';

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
            bag: Bag;
            wishlist: number[];
            status: string | null;
            auth: Auth;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
        flashDataType: {
            added?: AddedToBag;
            toast?: { type: 'success' | 'error' | 'info'; message: string };
        };
    }
}
