import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { MAIN_CONTENT_ID, SkipLink } from '@/components/layout/skip-link';
import { home } from '@/routes';

/*
 * Checkout has no main menu (DESIGN section 10, picture 07): a way back to
 * the bag and the brand name, so the shopper is not drawn away.
 */
export default function CheckoutLayout({
    children,
    backHref,
}: {
    children: ReactNode;
    backHref?: string;
}) {
    const { props } = usePage();

    return (
        <div className="flex min-h-svh flex-col">
            <SkipLink />
            <header className="border-b border-hairline bg-off-white">
                <div className="mx-auto grid h-header max-w-container grid-cols-[1fr_auto_1fr] items-center px-s4 md:px-s6">
                    <div>
                        <Link
                            href={backHref ?? '/bag'}
                            className="inline-block py-s3 text-ui link-underline"
                        >
                            <span className="max-md:hidden">Return to bag</span>
                            <span className="md:hidden">Back to bag</span>
                        </Link>
                    </div>
                    <Link
                        href={home.url()}
                        className="font-serif text-[20px] leading-none whitespace-nowrap md:text-[26px]"
                    >
                        {props.store.name}
                    </Link>
                    <div />
                </div>
            </header>
            <main
                id={MAIN_CONTENT_ID}
                tabIndex={-1}
                className="flex-1 outline-none"
            >
                {children}
            </main>
        </div>
    );
}
