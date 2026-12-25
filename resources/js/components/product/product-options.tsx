import { Heart } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';

import { ColourSwatches } from '@/components/product/colour-swatches';
import { QuantityStepper } from '@/components/product/quantity-stepper';
import { SizeSelector } from '@/components/product/size-selector';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { AddToBag, ProductCard, ToggleWishlist } from '@/types';

export const CHOOSE_SIZE = 'Choose a size to add this to your bag.';

type ProductOptionsProps = {
    product: ProductCard;
    colourId: number;
    onColour: (colourId: number) => void;
    onAdd?: AddToBag;
    onWish?: ToggleWishlist;
    wished?: boolean;
    withQuantity?: boolean;
    onGuide?: () => void;
    /** Shown beside the quantity, such as the delivery estimate (PDP-6). */
    note?: ReactNode;
    adding?: boolean;
    /** Pin Add to bag to the bottom of the screen on phones (picture 05). */
    stickyOnPhone?: boolean;
};

/**
 * Colour, size, quantity and the buttons, shared by the product page and
 * quick view (PDP-3, PDP-5, CAT-8). Adding without a size shows a clear
 * message instead of adding.
 */
export function ProductOptions({
    product,
    colourId,
    onColour,
    onAdd,
    onWish,
    wished = false,
    withQuantity = false,
    onGuide,
    note,
    adding = false,
    stickyOnPhone = false,
}: ProductOptionsProps) {
    const [variantId, setVariantId] = useState<number | null>(null);
    const [quantity, setQuantity] = useState(1);
    const [error, setError] = useState<string | null>(null);

    const sizes = product.variants.filter(
        (variant) => variant.colourId === colourId,
    );
    const chosen = sizes.find((variant) => variant.id === variantId) ?? null;

    // A single in-stock size, such as One size, is chosen for the shopper.
    const only = sizes.length === 1 && sizes[0]?.inStock ? sizes[0] : null;
    const variant = chosen ?? only;

    const add = () => {
        if (!variant) {
            setError(CHOOSE_SIZE);

            return;
        }

        onAdd?.(product, variant, quantity);
    };

    return (
        <div className="grid gap-s5">
            <ColourSwatches
                colours={product.colours}
                value={colourId}
                onChange={(id) => {
                    onColour(id);
                    // Sizes differ between colours, so choose again.
                    setVariantId(null);
                    setError(null);
                }}
            />
            {(sizes.length > 1 || !only) && (
                <SizeSelector
                    variants={sizes}
                    value={variantId}
                    error={error}
                    onGuide={onGuide}
                    onChange={(id) => {
                        setVariantId(id);
                        setError(null);
                    }}
                />
            )}
            <div className="grid gap-s3">
                {(withQuantity || note) && (
                    <div className="grid grid-cols-[auto_1fr] items-center gap-s3">
                        {withQuantity && (
                            <QuantityStepper
                                value={quantity}
                                onChange={setQuantity}
                            />
                        )}
                        {note && (
                            <p className="text-small text-ink-muted">{note}</p>
                        )}
                    </div>
                )}
                <div
                    className={cn(
                        'grid gap-s3',
                        stickyOnPhone &&
                            'max-md:fixed max-md:inset-x-0 max-md:bottom-0 max-md:z-20 max-md:grid-cols-[1fr_auto] max-md:gap-s2 max-md:border-t max-md:border-hairline max-md:bg-off-white max-md:px-s4 max-md:py-s3',
                    )}
                >
                    <Button
                        full
                        disabled={product.soldOut || adding}
                        onClick={add}
                    >
                        {product.soldOut
                            ? 'Sold out'
                            : adding
                              ? 'Adding…'
                              : 'Add to bag'}
                    </Button>
                    {onWish && (
                        <Button
                            full
                            variant="secondary"
                            aria-pressed={wished}
                            aria-label={
                                wished ? 'Saved to wishlist' : 'Add to wishlist'
                            }
                            onClick={() => onWish(product, !wished)}
                            className={cn(
                                stickyOnPhone &&
                                    'max-md:size-control max-md:px-0',
                            )}
                        >
                            <Heart
                                aria-hidden="true"
                                className="size-[18px]"
                                strokeWidth={1.5}
                                fill={wished ? 'currentColor' : 'none'}
                            />
                            <span
                                className={cn(
                                    stickyOnPhone && 'max-md:sr-only',
                                )}
                            >
                                {wished
                                    ? 'Saved to wishlist'
                                    : 'Add to wishlist'}
                            </span>
                        </Button>
                    )}
                </div>
            </div>
        </div>
    );
}
