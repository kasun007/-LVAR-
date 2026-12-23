import { createInertiaApp } from '@inertiajs/react';

import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import AdminLayout from '@/layouts/admin-layout';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import CheckoutLayout from '@/layouts/checkout-layout';
import SettingsLayout from '@/layouts/settings/layout';
import StorefrontLayout from '@/layouts/storefront-layout';

const storeName = import.meta.env.VITE_APP_NAME || 'Luxury Fashion';

void createInertiaApp({
    title: (title) => (title ? `${title} | ${storeName}` : storeName),
    // The page's folder decides its frame (DESIGN section 2).
    layout: (name) => {
        switch (true) {
            case name.startsWith('storefront/'):
                return StorefrontLayout;
            case name.startsWith('checkout/'):
                return CheckoutLayout;
            case name.startsWith('admin/'):
                return AdminLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return StorefrontLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: 'var(--color-black)',
    },
});
