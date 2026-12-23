import { Link } from '@inertiajs/react';

import { Panel } from '@/components/ui/panel';
import {
    accountLinks,
    brandLinks,
    isCurrent,
    shopLinks,
} from '@/lib/navigation';

type MobileMenuProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    currentUrl: string;
};

/** Every link, the account and the wishlist, reachable on a phone (NAV-5). */
export function MobileMenu({
    open,
    onOpenChange,
    currentUrl,
}: MobileMenuProps) {
    const close = () => onOpenChange(false);

    return (
        <Panel
            open={open}
            onOpenChange={onOpenChange}
            side="left"
            title="Menu"
            showTitle={false}
            closeLabel="Close menu"
            className="overflow-y-auto"
        >
            <nav aria-label="Menu" className="grid px-s4 pt-s5 pb-s6">
                <ul className="grid">
                    {[...shopLinks, ...brandLinks].map((link) => (
                        <li key={link.href}>
                            <Link
                                href={link.href}
                                onClick={close}
                                aria-current={
                                    isCurrent(link.href, currentUrl)
                                        ? 'page'
                                        : undefined
                                }
                                className="block py-[10px] font-serif text-title"
                            >
                                {link.label}
                            </Link>
                        </li>
                    ))}
                </ul>
                <ul className="mt-s5 grid border-t border-hairline pt-s4 text-ui">
                    {accountLinks.map((link) => (
                        <li key={link.href}>
                            <Link
                                href={link.href}
                                onClick={close}
                                className="inline-block link-draw py-s3"
                            >
                                {link.label}
                            </Link>
                        </li>
                    ))}
                </ul>
            </nav>
        </Panel>
    );
}
