import { Link } from '@inertiajs/react';
import { Heart } from 'lucide-react';
import { useState } from 'react';

import { ColourSwatches } from '@/components/product/colour-swatches';
import { ProductImage } from '@/components/product/product-image';
import { IconButton } from '@/components/ui/icon-button';
import { cn } from '@/lib/utils';
import type { AddToBag, ProductCard as Product, ToggleWishlist } from '@/types';

type ProductCardProps = {
    product: Product;
    wished?: boolean;
    onAdd?: AddToBag;
    onWish?: ToggleWishlist;
    onQuickView?: (product: Product) => void;
    /** Image sizes for the grid it sits in. */
    sizes?: string;
};

const GRID_SIZES = '(min-width: 1081px) 25vw, (min-width: 701px) 33vw, 50vw';

/**
 * CAT-1 to CAT-5, CAT-8: picture, name, LKR price and colours; the label
 * set in admin; the next picture on hover; quick add with a size; the
 * wishlist heart; and quick view.
 */
export function ProductCard({
    product,
    wished = false,
    onAdd,
    onWish,
    onQuickView,
    sizes = GRID_SIZES,
}: ProductCardProps) {
    const [colourId, setColourId] = useState(product.colours[0]?.id ?? 0);
    const [choosing, setChoosing] = useState(false);

    const colour =
        product.colours.find((item) => item.id === colourId) ??
        product.colours[0];
    const sizesForColour = product.variants.filter(
        (variant) => variant.colourId === colour?.id,
    );

    const quickAdd = () => {
        const [only] = sizesForColour;

        // One size, such as a bag: add it straight away.
        if (sizesForColour.length === 1 && only?.inStock) {
            onAdd?.(product, only);

            return;
        }

        setChoosing(true);
    };

    return (
        <article className="group grid min-w-0 content-start">
            <div className="relative overflow-hidden bg-beige">
                <Link
                    href={product.url}
                    aria-label={product.name}
                    className="block"
                >
                    {colour?.image ? (
                        <ProductImage
                            image={colour.image}
                            sizes={sizes}
                            alt={`${product.name}, ${colour.name}`}
                            className="aspect-3/4 w-full"
                        />
                    ) : (
                        <span className="block aspect-3/4 w-full bg-beige" />
                    )}
                    {colour?.hoverImage && (
                        <span className="absolute inset-0 opacity-0 transition-opacity duration-500 can-hover:group-hover:opacity-100">
                            <ProductImage
                                image={colour.hoverImage}
                                sizes={sizes}
                                alt=""
                                className="size-full"
                            />
                        </span>
                    )}
                </Link>

                {product.soldOut ? (
                    <span className="absolute top-0 left-0 bg-off-white px-s3 py-s2 text-caps text-ink-muted uppercase">
                        Sold out
                    </span>
                ) : (
                    product.label && (
                        <span className="absolute top-0 left-0 bg-off-white px-s3 py-s2 text-caps uppercase">
                            {product.label}
                        </span>
                    )
                )}

                <span className="absolute top-0 right-0">
                    <IconButton
                        icon={Heart}
                        label={
                            wished
                                ? `Remove ${product.name} from wishlist`
                                : `Add ${product.name} to wishlist`
                        }
                        filled={wished}
                        aria-pressed={wished}
                        onClick={() => onWish?.(product, !wished)}
                    />
                </span>

                {!product.soldOut && (
                    <div
                        className={cn(
                            'absolute inset-x-0 bottom-0 bg-off-white transition-[opacity,transform] duration-240',
                            !choosing &&
                                'can-hover:translate-y-2 can-hover:opacity-0 can-hover:group-focus-within:translate-y-0 can-hover:group-focus-within:opacity-100 can-hover:group-hover:translate-y-0 can-hover:group-hover:opacity-100',
                        )}
                    >
                        {choosing ? (
                            <div
                                role="group"
                                aria-label={`Choose a size for ${product.name}`}
                                className="flex"
                            >
                                {sizesForColour.map((variant) => (
                                    <button
                                        key={variant.id}
                                        type="button"
                                        disabled={!variant.inStock}
                                        aria-label={
                                            variant.inStock
                                                ? variant.size
                                                : `${variant.size}, sold out`
                                        }
                                        onClick={() => {
                                            setChoosing(false);
                                            onAdd?.(product, variant);
                                        }}
                                        className="h-control-sm flex-1 text-ui hover:bg-black hover:text-on-dark disabled:text-ink-muted disabled:line-through disabled:hover:bg-transparent disabled:hover:text-ink-muted"
                                    >
                                        {variant.size}
                                    </button>
                                ))}
                            </div>
                        ) : (
                            <div className="flex">
                                <button
                                    type="button"
                                    onClick={quickAdd}
                                    className="h-control-sm flex-1 text-ui hover:bg-black hover:text-on-dark"
                                >
                                    Quick add
                                    <span className="sr-only">
                                        , {product.name}
                                    </span>
                                </button>
                                {onQuickView && (
                                    <button
                                        type="button"
                                        onClick={() => onQuickView(product)}
                                        className="h-control-sm flex-1 border-l border-hairline text-ui hover:bg-black hover:text-on-dark"
                                    >
                                        Quick view
                                        <span className="sr-only">
                                            , {product.name}
                                        </span>
                                    </button>
                                )}
                            </div>
                        )}
                    </div>
                )}
            </div>

            <div className="flex flex-wrap items-baseline justify-between gap-x-s3 gap-y-s1 pt-s3 pb-s1">
                <h3 className="text-ui">
                    <Link
                        href={product.url}
                        className="can-hover:hover:underline can-hover:hover:underline-offset-4"
                    >
                        {product.name}
                    </Link>
                </h3>
                <p className="text-small tabular-nums">
                    {product.priceFormatted}
                </p>
            </div>
            {product.colours.length > 0 && (
                <ColourSwatches
                    small
                    colours={product.colours}
                    value={colour?.id ?? 0}
                    onChange={setColourId}
                    label={`Colours for ${product.name}`}
                />
            )}
        </article>
    );
}
