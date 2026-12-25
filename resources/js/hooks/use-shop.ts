import { useDrawers } from '@/hooks/use-drawers';
import type { AddToBag, ProductCard, ToggleWishlist } from '@/types';

/**
 * What product cards, quick view and the product page call to add to the
 * bag or wishlist. Phase 5 connects these to the server.
 */
export function useShop(): {
    add: AddToBag;
    toggleWish: ToggleWishlist;
    isWished: (product: ProductCard) => boolean;
} {
    const drawers = useDrawers();

    return {
        add: () => drawers.show('bag'),
        toggleWish: () => undefined,
        isWished: () => false,
    };
}
