import type { InertiaLinkProps } from '@inertiajs/react';
import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { extendTailwindMerge } from 'tailwind-merge';

/*
 * tailwind-merge only knows the default scale. Without this, the theme's
 * type names (text-ui, text-caps…) look like colours, and `cn('text-ui',
 * 'text-charcoal')` would silently drop one of them.
 */
const twMerge = extendTailwindMerge({
    extend: {
        classGroups: {
            'font-size': [
                {
                    text: [
                        'campaign',
                        'display-lg',
                        'title',
                        'title-sm',
                        'lead',
                        'body',
                        'ui',
                        'small',
                        'caps',
                        'micro',
                    ],
                },
            ],
        },
    },
});

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function toUrl(url: NonNullable<InertiaLinkProps['href']>): string {
    return typeof url === 'string' ? url : url.url;
}
