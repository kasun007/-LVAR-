import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { MAIN_CONTENT_ID, SkipLink } from '@/components/layout/skip-link';
import type { NavLink } from '@/lib/navigation';
import { adminLinks } from '@/lib/admin-navigation';

/*
 * The admin area (picture 08): the same theme with tighter spacing, a black
 * side bar and the page on off-white. Phase 3 supplies the links as the
 * admin routes are built.
 */
export default function AdminLayout({
    children,
    links = adminLinks,
}: {
    children: ReactNode;
    links?: NavLink[];
}) {
    const { props, url } = usePage();

    return (
        <div className="grid min-h-svh lg:grid-cols-[220px_1fr]">
            <SkipLink />
            <aside className="bg-black px-s5 py-s5 text-on-dark lg:py-s6">
                <p className="pb-s6 text-center font-serif text-[26px] leading-none">
                    {props.store.name}
                </p>
                <nav aria-label="Admin">
                    <ul className="grid gap-s1 text-ui">
                        {links.map((link) => (
                            <li key={link.href}>
                                <Link
                                    href={link.href}
                                    aria-current={
                                        (
                                            link.href === '/admin'
                                                ? url === '/admin'
                                                : url.startsWith(link.href)
                                        )
                                            ? 'page'
                                            : undefined
                                    }
                                    className="inline-block py-s3 text-on-dark-muted hover:text-on-dark focus-visible:outline-on-dark aria-[current=page]:text-on-dark aria-[current=page]:underline aria-[current=page]:underline-offset-4"
                                >
                                    {link.label}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </nav>
                <div className="mt-s6 grid gap-s1 border-t border-charcoal pt-s5 text-ui">
                    <Link
                        href="/"
                        className="inline-block py-s3 text-on-dark-muted hover:text-on-dark focus-visible:outline-on-dark"
                    >
                        View the store
                    </Link>
                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        className="py-s3 text-left text-on-dark-muted hover:text-on-dark focus-visible:outline-on-dark"
                    >
                        Sign out
                    </Link>
                </div>
            </aside>
            <main
                id={MAIN_CONTENT_ID}
                tabIndex={-1}
                className="min-w-0 px-s4 py-s5 outline-none md:px-s6 md:py-s6"
            >
                {children}
            </main>
        </div>
    );
}
