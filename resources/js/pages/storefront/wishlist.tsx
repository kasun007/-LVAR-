import { Head } from '@inertiajs/react';

import { ProductListing } from '@/components/product/product-listing';
import { EmptyState } from '@/components/ui/empty-state';
import products from '@/routes/products';
import type { ProductCard } from '@/types';

/** PAGE-5: saved products, each with quick add to the bag. */
export default function Wishlist({
    products: saved,
}: {
    products: ProductCard[];
}) {
    return (
        <>
            <Head title="Wishlist" />
            <div className="mx-auto max-w-container px-s4 pt-s6 pb-s7 md:px-s6 md:pt-s7 md:pb-s8">
                <h1 className="mb-s6 font-serif text-display-lg">Wishlist</h1>
                {saved.length === 0 ? (
                    <EmptyState
                        kind="wishlist"
                        action={{
                            label: 'Shop new arrivals',
                            href: products.newArrivals.url(),
                        }}
                    />
                ) : (
                    <>
                        <p className="mb-s6 text-small text-ink-muted">
                            {saved.length} saved{' '}
                            {saved.length === 1 ? 'piece' : 'pieces'}
                        </p>
                        <ProductListing products={saved} />
                    </>
                )}
            </div>
        </>
    );
}
