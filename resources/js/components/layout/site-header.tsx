import { Link } from '@inertiajs/react';
import { Menu, Search, ShoppingBag, User } from 'lucide-react';

import { IconButton } from '@/components/ui/icon-button';
import { brandLinks, isCurrent, shopLinks } from '@/lib/navigation';
import type { NavLink } from '@/lib/navigation';
import { cn } from '@/lib/utils';
import { home } from '@/routes';

type SiteHeaderProps = {
    brand: string;
    currentUrl: string;
    bagCount: number;
    accountHref: string;
    onSearch: () => void;
    onBag: () => void;
    onMenu: () => void;
    /** Transparent, with light text, over the home campaign image. */
    overlay?: boolean;
};

function NavLinks({
    label,
    links,
    currentUrl,
}: {
    label: string;
    links: NavLink[];
    currentUrl: string;
}) {
    return (
        <nav aria-label={label} className="hidden lg:block">
            <ul className="flex gap-[clamp(16px,2.2vw,32px)] whitespace-nowrap">
                {links.map((link) => (
                    <li key={link.href}>
                        <Link
                            href={link.href}
                            aria-current={
                                isCurrent(link.href, currentUrl)
                                    ? 'page'
                                    : undefined
                            }
                            className="inline-block link-draw py-s3 text-caps uppercase"
                        >
                            {link.label}
                        </Link>
                    </li>
                ))}
            </ul>
        </nav>
    );
}

/*
 * NAV-1 to NAV-5: the logo in the centre, four links left and two right,
 * search, account and bag icons, a bar that stays at the top while
 * scrolling, and a menu button in place of the links below 1081px.
 */
export function SiteHeader({
    brand,
    currentUrl,
    bagCount,
    accountHref,
    onSearch,
    onBag,
    onMenu,
    overlay = false,
}: SiteHeaderProps) {
    return (
        <header
            data-overlay={overlay || undefined}
            className={cn(
                'sticky top-0 z-30 border-b transition-colors duration-300',
                overlay
                    ? 'border-transparent bg-transparent text-on-dark [&_:focus-visible]:outline-on-dark'
                    : 'border-hairline bg-off-white text-charcoal',
            )}
        >
            <div className="mx-auto grid h-[60px] max-w-container grid-cols-[1fr_auto_1fr] items-center gap-s2 px-[6px] md:h-header md:gap-s5 md:px-[28px]">
                <div className="flex min-w-0 items-center gap-s5">
                    <IconButton
                        icon={Menu}
                        label="Menu"
                        onClick={onMenu}
                        className="lg:hidden"
                    />
                    <div className="ml-s3">
                        <NavLinks
                            label="Shop"
                            links={shopLinks}
                            currentUrl={currentUrl}
                        />
                    </div>
                </div>

                <Link
                    href={home.url()}
                    className="text-center font-serif text-[23px] leading-none whitespace-nowrap md:text-[26px]"
                >
                    {brand}
                </Link>

                <div className="flex min-w-0 items-center justify-end gap-s5">
                    <NavLinks
                        label="Brand"
                        links={brandLinks}
                        currentUrl={currentUrl}
                    />
                    <div className="flex justify-end">
                        <IconButton
                            icon={Search}
                            label="Search"
                            onClick={onSearch}
                        />
                        <Link
                            href={accountHref}
                            aria-label="Account"
                            className={cn(
                                'hidden size-control-sm place-items-center lg:grid',
                            )}
                        >
                            <User
                                aria-hidden="true"
                                className="size-5"
                                strokeWidth={1.5}
                            />
                        </Link>
                        <IconButton
                            icon={ShoppingBag}
                            label="Shopping bag"
                            count={bagCount}
                            onClick={onBag}
                        />
                    </div>
                </div>
            </div>
        </header>
    );
}
