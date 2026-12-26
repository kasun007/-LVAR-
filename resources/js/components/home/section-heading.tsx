import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

/**
 * A small capitals line over a serif heading, used to open each part of
 * the home page.
 */
export function SectionHeading({
    eyebrow,
    children,
    className,
    id,
}: {
    eyebrow: string;
    children: ReactNode;
    className?: string;
    id?: string;
}) {
    return (
        <div className={cn('grid gap-s3', className)}>
            <p className="text-caps text-ink-muted uppercase">{eyebrow}</p>
            <h2 id={id} className="font-serif text-title">
                {children}
            </h2>
        </div>
    );
}
