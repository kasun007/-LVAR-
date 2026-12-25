import { router, usePage } from '@inertiajs/react';
import { useCallback, useState } from 'react';

import { useDrawers } from '@/hooks/use-drawers';
import bag from '@/routes/bag';
import wishlist from '@/routes/wishlist';
import type { AddToBag, ProductCard, ToggleWishlist } from '@/types';

/**
 * What product cards, quick view and the product page call to add to the
 * bag or wishlist. The server decides everything and its answer replaces
 * the page's props, so every page shows the same bag (DESIGN section 5).
 */
export function useShop(): {
    add: AddToBag;
    adding: boolean;
    toggleWish: ToggleWishlist;
    isWished: (product: ProductCard) => boolean;
} {
    const drawers = useDrawers();
    const { props } = usePage();
    const [adding, setAdding] = useState(false);
    const saved = props.wishlist;

    const add: AddToBag = useCallback(
        (_product, variant, quantity = 1) => {
            router.post(
                bag.items.store.url(),
                { variant_id: variant.id, quantity },
                {
                    preserveScroll: true,
                    preserveState: true,
                    onStart: () => setAdding(true),
                    onFinish: () => setAdding(false),
                    // BAG-1: the drawer opens after adding.
                    onSuccess: (page) => {
                        if (page.flash.added) {
                            drawers.show('bag');
                        }
                    },
                },
            );
        },
        [drawers],
    );

    const toggleWish: ToggleWishlist = useCallback((product, wished) => {
        const options = { preserveScroll: true, preserveState: true };

        if (wished) {
            router.put(wishlist.update.url(product.id), {}, options);
        } else {
            router.delete(wishlist.destroy.url(product.id), options);
        }
    }, []);

    return {
        add,
        adding,
        toggleWish,
        isWished: (product) => saved.includes(product.id),
    };
}
