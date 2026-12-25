import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

/** Four columns from 1081px, three from 701px, two below (DESIGN section 10). */
export function ProductGrid({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'grid grid-cols-2 gap-x-s3 gap-y-s5 md:grid-cols-3 md:gap-x-s5 md:gap-y-s6 lg:grid-cols-4',
                className,
            )}
        >
            {children}
        </div>
    );
}

/** A card-shaped placeholder while products load (UX-2). */
export function ProductSkeleton() {
    return (
        <div aria-hidden="true" className="grid gap-s3">
            <i className="block aspect-3/4 animate-pulse bg-ivory" />
            <i className="block h-3.5 w-3/5 animate-pulse bg-ivory" />
            <i className="block h-3.5 w-1/3 animate-pulse bg-ivory" />
        </div>
    );
}

export function ProductGridSkeleton({ count = 8 }: { count?: number }) {
    return (
        <ProductGrid>
            {Array.from({ length: count }, (_, index) => (
                <ProductSkeleton key={index} />
            ))}
        </ProductGrid>
    );
}
