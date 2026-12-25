import { useState } from 'react';

import { cn } from '@/lib/utils';
import type { Image } from '@/types';

type ProductImageProps = {
    image: Image;
    /** Which width the image takes up, for the browser to pick a copy. */
    sizes: string;
    /** Only the hero loads early (DESIGN section 5). */
    priority?: boolean;
    className?: string;
    alt?: string;
};

/**
 * A product photograph. Width and height reserve its space so nothing jumps
 * while it loads; srcset lets the browser fetch the right size; it fades
 * in over 500ms (UX-1).
 */
export function ProductImage({
    image,
    sizes,
    priority = false,
    className,
    alt,
}: ProductImageProps) {
    const [loaded, setLoaded] = useState(false);

    return (
        <img
            src={image.url}
            srcSet={image.srcset || undefined}
            sizes={image.srcset ? sizes : undefined}
            width={image.width}
            height={image.height}
            alt={alt ?? image.alt}
            loading={priority ? 'eager' : 'lazy'}
            fetchPriority={priority ? 'high' : undefined}
            decoding="async"
            onLoad={() => setLoaded(true)}
            ref={(element) => {
                // Cached images can finish before React attaches onLoad.
                if (element?.complete) {
                    setLoaded(true);
                }
            }}
            className={cn(
                'block bg-beige object-cover transition-opacity duration-500',
                loaded ? 'opacity-100' : 'opacity-0',
                className,
            )}
        />
    );
}
