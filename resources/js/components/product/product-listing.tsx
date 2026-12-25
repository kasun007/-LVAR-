import { useState } from 'react';

import { ProductCard } from '@/components/product/product-card';
import { ProductGrid } from '@/components/product/product-grid';
import { QuickView } from '@/components/product/quick-view';
import { useShop } from '@/hooks/use-shop';
import type { ProductCard as Product } from '@/types';

/** A grid of product cards with quick view, connected to the bag and wishlist. */
export function ProductListing({ products }: { products: Product[] }) {
    const shop = useShop();
    const [preview, setPreview] = useState<Product | null>(null);

    return (
        <>
            <ProductGrid>
                {products.map((product) => (
                    <ProductCard
                        key={product.id}
                        product={product}
                        wished={shop.isWished(product)}
                        onAdd={shop.add}
                        onWish={shop.toggleWish}
                        onQuickView={setPreview}
                    />
                ))}
            </ProductGrid>
            <QuickView
                product={preview}
                onClose={() => setPreview(null)}
                onAdd={(product, variant, quantity) => {
                    setPreview(null);
                    shop.add(product, variant, quantity);
                }}
                onWish={shop.toggleWish}
                wished={preview ? shop.isWished(preview) : false}
            />
        </>
    );
}
