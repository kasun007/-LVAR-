import { usePage } from '@inertiajs/react';

import { cn } from '@/lib/utils';

/**
 * The brand, set in type with no logo until the client confirms one
 * (REQUIREMENTS section 10). Replaces the starter kit's Laravel mark.
 */
export default function AppLogoIcon({ className }: { className?: string }) {
    const { props } = usePage();

    return (
        <span
            className={cn(
                'inline-block w-auto font-serif text-[26px] leading-none whitespace-nowrap text-charcoal',
                className?.includes('text-white') && 'text-on-dark',
            )}
        >
            {props.store.name}
        </span>
    );
}
