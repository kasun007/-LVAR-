import { Link } from '@inertiajs/react';

import { cn } from '@/lib/utils';

/**
 * An underlined capitals link laid over a photograph (HOME-3). The line
 * draws in slightly on hover.
 */
export function CampaignLink({
    href,
    children,
    className,
}: {
    href: string;
    children: string;
    className?: string;
}) {
    return (
        <Link
            href={href}
            className={cn(
                'inline-flex h-control-sm items-center bg-[linear-gradient(currentColor,currentColor)] bg-size-[100%_1px] bg-position-[50%_calc(100%-6px)] bg-no-repeat px-s2 text-caps text-on-dark uppercase transition-[background-size] hover:bg-size-[calc(100%-28px)_1px] focus-visible:outline-on-dark',
                className,
            )}
        >
            {children}
        </Link>
    );
}
