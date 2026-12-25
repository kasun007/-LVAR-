import { Link } from '@inertiajs/react';
import { useState } from 'react';

import { ProductImage } from '@/components/product/product-image';
import { ProductOptions } from '@/components/product/product-options';
import { Modal } from '@/components/ui/modal';
import type { AddToBag, ProductCard, ToggleWishlist } from '@/types';

type QuickViewProps = {
    product: ProductCard | null;
    onClose: () => void;
    onAdd?: AddToBag;
    onWish?: ToggleWishlist;
    wished?: boolean;
};

/** Colour, size and Add to bag without leaving the page (CAT-8). */
export function QuickView({
    product,
    onClose,
    onAdd,
    onWish,
    wished,
}: QuickViewProps) {
    return (
        <Modal
            open={product !== null}
            onOpenChange={(open) => !open && onClose()}
            title={product ? `Quick view, ${product.name}` : 'Quick view'}
            showTitle={false}
            closeLabel="Close quick view"
            className="max-w-[880px] p-0"
        >
            {product && (
                <QuickViewBody
                    key={product.id}
                    product={product}
                    onAdd={onAdd}
                    onWish={onWish}
                    wished={wished}
                />
            )}
        </Modal>
    );
}

function QuickViewBody({
    product,
    onAdd,
    onWish,
    wished,
}: Omit<QuickViewProps, 'onClose' | 'product'> & { product: ProductCard }) {
    const [colourId, setColourId] = useState(product.colours[0]?.id ?? 0);
    const colour = product.colours.find((item) => item.id === colourId);

    return (
        <div className="grid md:grid-cols-2">
            {colour?.image ? (
                <ProductImage
                    image={colour.image}
                    sizes="(min-width: 701px) 440px, 100vw"
                    alt={`${product.name}, ${colour.name}`}
                    className="aspect-4/5 size-full"
                />
            ) : (
                <span className="aspect-4/5 bg-beige" />
            )}
            <div className="grid content-end gap-s4 px-s5 pt-s7 pb-s5 md:px-s6">
                <div>
                    <h2 className="font-serif text-title-sm">{product.name}</h2>
                    <p className="text-body tabular-nums">
                        {product.priceFormatted}
                    </p>
                </div>
                <ProductOptions
                    product={product}
                    colourId={colourId}
                    onColour={setColourId}
                    onAdd={onAdd}
                    onWish={onWish}
                    wished={wished}
                />
                <Link
                    href={product.url}
                    className="justify-self-start py-s3 text-ui link-underline"
                >
                    View full details
                </Link>
            </div>
        </div>
    );
}
