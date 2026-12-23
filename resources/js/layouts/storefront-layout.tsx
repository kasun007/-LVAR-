import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { BagDrawer } from '@/components/bag/bag-drawer';
import { AnnouncementBar } from '@/components/layout/announcement-bar';
import { MobileMenu } from '@/components/layout/mobile-menu';
import { SiteFooter } from '@/components/layout/site-footer';
import { SiteHeader } from '@/components/layout/site-header';
import { MAIN_CONTENT_ID, SkipLink } from '@/components/layout/skip-link';
import { SearchPanel } from '@/components/search/search-panel';
import { DrawerProvider, useDrawers } from '@/hooks/use-drawers';
import { account } from '@/routes';

function StorefrontFrame({ children }: { children: ReactNode }) {
    const { props, url } = usePage();
    const drawers = useDrawers();

    return (
        <div className="flex min-h-svh flex-col">
            <SkipLink />
            {props.announcement && (
                <AnnouncementBar announcement={props.announcement} />
            )}
            <SiteHeader
                brand={props.store.name}
                currentUrl={url}
                bagCount={props.bag.count}
                accountHref={account.url()}
                onSearch={() => drawers.show('search')}
                onBag={() => drawers.show('bag')}
                onMenu={() => drawers.show('menu')}
            />

            <main
                id={MAIN_CONTENT_ID}
                tabIndex={-1}
                className="flex-1 outline-none"
            >
                {children}
            </main>

            <SiteFooter brand={props.store.name} />

            <MobileMenu
                open={drawers.open === 'menu'}
                onOpenChange={(open) => drawers.setOpen('menu', open)}
                currentUrl={url}
            />
            <SearchPanel
                open={drawers.open === 'search'}
                onOpenChange={(open) => drawers.setOpen('search', open)}
            />
            <BagDrawer
                open={drawers.open === 'bag'}
                onOpenChange={(open) => drawers.setOpen('bag', open)}
                count={props.bag.count}
            />
        </div>
    );
}

/** Every storefront page: announcement, header, content, footer (NAV-1 to 6). */
export default function StorefrontLayout({
    children,
}: {
    children: ReactNode;
}) {
    return (
        <DrawerProvider>
            <StorefrontFrame>{children}</StorefrontFrame>
        </DrawerProvider>
    );
}
