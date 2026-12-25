import { router } from '@inertiajs/react';
import { useCallback, useState } from 'react';

import type { ProductFilters } from '@/types';

type Change = { category?: string | null; sort?: string; page?: number };

/**
 * Keeps the grid's filters in the address (CAT-6), so a filtered list can be
 * shared. Changing one filter keeps the others and starts again from the
 * first page; "Show more" keeps everything and asks for the next page.
 */
export function useProductFilters(filters: ProductFilters, path: string) {
    const [loading, setLoading] = useState(false);

    const query = useCallback(
        (change: Change): Record<string, string | number> => {
            const next = {
                category:
                    change.category === undefined
                        ? filters.category
                        : change.category,
                sort: change.sort ?? filters.sort,
                page: change.page ?? 1,
            };
            const params: Record<string, string | number> = {};

            if (next.category) {
                params.category = next.category;
            }

            // Leave defaults out, so equal lists share one address.
            if (next.sort !== filters.defaultSort) {
                params.sort = next.sort;
            }

            if (next.page > 1) {
                params.page = next.page;
            }

            return params;
        },
        [filters],
    );

    const visit = useCallback(
        (change: Change, options: { preserveScroll?: boolean } = {}) => {
            router.get(path, query(change), {
                preserveState: true,
                preserveScroll: options.preserveScroll ?? false,
                replace: change.page !== undefined,
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            });
        },
        [path, query],
    );

    return {
        loading,
        query,
        setCategory: (category: string | null) => visit({ category }),
        setSort: (sort: string) => visit({ sort }),
        showMore: () =>
            visit({ page: filters.page + 1 }, { preserveScroll: true }),
    };
}
