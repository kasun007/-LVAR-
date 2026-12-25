import { Head } from '@inertiajs/react';

import { ProductListing } from '@/components/product/product-listing';
import type { Collection, ProductCard } from '@/types';

/** PAGE-2: one collection, its story and its pieces. */
export default function CollectionShow({
    collection,
    products,
}: {
    collection: Collection;
    products: ProductCard[];
}) {
    return (
        <>
            <Head title={collection.name}>
                {collection.story && (
                    <meta
                        name="description"
                        head-key="description"
                        content={collection.story}
                    />
                )}
            </Head>
            {collection.heroUrl && (
                <div className="aspect-[2/1] max-h-[70svh] w-full overflow-hidden bg-sand md:aspect-[3/1]">
                    <img
                        src={collection.heroUrl}
                        alt=""
                        fetchPriority="high"
                        className="size-full object-cover"
                    />
                </div>
            )}
            <div className="mx-auto max-w-container px-s4 pt-s6 pb-s7 md:px-s6 md:pt-s7 md:pb-s8">
                <h1 className="font-serif text-display-lg">
                    {collection.name}
                </h1>
                {collection.story && (
                    <p className="mt-s4 max-w-[60ch] text-lead text-ink-muted">
                        {collection.story}
                    </p>
                )}
                <p className="mt-s5 mb-s6 text-small text-ink-muted">
                    {products.length}{' '}
                    {products.length === 1 ? 'piece' : 'pieces'}
                </p>
                <ProductListing products={products} />
            </div>
        </>
    );
}
