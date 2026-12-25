import { useEffect, useState } from 'react';

import type { ProductCard } from '@/types';

export const SEARCH_DELAY = 250;
export const MIN_QUERY = 2;

/**
 * Product suggestions while typing (CAT-9). Waits 250ms after the last key
 * and cancels the request before, so results never arrive out of order
 * (DESIGN section 5).
 */
export function useSearch(query: string) {
    const [results, setResults] = useState<ProductCard[]>([]);
    const [loading, setLoading] = useState(false);
    const term = query.trim();

    useEffect(() => {
        if (term.length < MIN_QUERY) {
            setResults([]);
            setLoading(false);

            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setLoading(true);
            fetch(`/search?q=${encodeURIComponent(term)}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            })
                .then((response) =>
                    response.ok ? response.json() : { products: [] },
                )
                .then((data: { products: ProductCard[] }) => {
                    setResults(data.products);
                    setLoading(false);
                })
                .catch((error: unknown) => {
                    if (
                        !(
                            error instanceof DOMException &&
                            error.name === 'AbortError'
                        )
                    ) {
                        setResults([]);
                        setLoading(false);
                    }
                });
        }, SEARCH_DELAY);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [term]);

    return { results, loading, searching: term.length >= MIN_QUERY };
}
