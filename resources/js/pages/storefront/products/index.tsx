import { Head, usePage } from '@inertiajs/react';

import { FilterBar } from '@/components/product/filter-bar';
import { ProductGridSkeleton } from '@/components/product/product-grid';
import { ProductListing } from '@/components/product/product-listing';
import { Button } from '@/components/ui/button';
import { useProductFilters } from '@/hooks/use-product-filters';
import type {
    Category,
    ProductCard,
    ProductFilters,
    SortOption,
} from '@/types';

type ProductIndexProps = {
    title: string;
    products: ProductCard[];
    total: number;
    hasMore: boolean;
    filters: ProductFilters;
    categories: Category[];
    sorts: SortOption[];
    canonical: string;
};

/** Clothing and New Arrivals (picture 03): CAT-6, CAT-7, PAGE-3, UX-2. */
export default function ProductIndex({
    title,
    products,
    total,
    hasMore,
    filters,
    categories,
    sorts,
    canonical,
}: ProductIndexProps) {
    const { url } = usePage();
    const path = url.split('?')[0] ?? url;
    const { loading, setCategory, setSort, showMore } = useProductFilters(
        filters,
        path,
    );
    const categoryName = categories.find(
        (category) => category.slug === filters.category,
    )?.name;
    const heading = categoryName && title === 'Clothing' ? categoryName : title;

    return (
        <>
            <Head title={heading}>
                <link rel="canonical" head-key="canonical" href={canonical} />
                <meta
                    name="description"
                    head-key="description"
                    content={`${heading}: ${total} pieces in linen, cotton and satin, delivered across Sri Lanka.`}
                />
            </Head>

            <div className="mx-auto max-w-container px-s4 pt-s6 pb-s7 md:px-s6 md:pt-s7 md:pb-s8">
                <h1 className="mb-s5 font-serif text-display-lg md:mb-s6">
                    {heading}
                </h1>

                <FilterBar
                    categories={categories}
                    category={filters.category}
                    sort={filters.sort}
                    sorts={sorts}
                    total={total}
                    onCategory={setCategory}
                    onSort={setSort}
                />

                <div className="mt-s6" aria-busy={loading}>
                    {loading && filters.page === 1 ? (
                        <ProductGridSkeleton />
                    ) : products.length > 0 ? (
                        <ProductListing products={products} />
                    ) : (
                        <p className="py-s7 text-center text-body text-ink-muted">
                            Nothing here yet. Try another category.
                        </p>
                    )}
                </div>

                {hasMore && (
                    <div className="mt-s7 grid justify-items-center gap-s3">
                        <p className="text-small text-ink-muted">
                            Showing {products.length} of {total}
                        </p>
                        <Button
                            variant="secondary"
                            onClick={showMore}
                            disabled={loading}
                        >
                            {loading ? 'Loading…' : 'Show more'}
                        </Button>
                    </div>
                )}
            </div>
        </>
    );
}
