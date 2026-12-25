import { Link } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { useId, useState } from 'react';

import { ProductImage } from '@/components/product/product-image';
import { IconButton } from '@/components/ui/icon-button';
import { Panel } from '@/components/ui/panel';
import { useSearch } from '@/hooks/use-search';
import products from '@/routes/products';

type SearchPanelProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

const SUGGESTIONS = ['Linen', 'Satin', 'Dresses', 'Trousers', 'Bags'];

/** Opens from the top (NAV-2); products appear while typing (CAT-9). */
export function SearchPanel({ open, onOpenChange }: SearchPanelProps) {
    const [query, setQuery] = useState('');
    const inputId = useId();
    const { results, loading, searching } = useSearch(query);
    const close = () => onOpenChange(false);

    const message = !searching
        ? 'Start typing to see products.'
        : loading && results.length === 0
          ? 'Searching…'
          : results.length === 0
            ? `Nothing matches “${query.trim()}”. Try a category or a fabric.`
            : `${results.length} ${results.length === 1 ? 'product' : 'products'}`;

    return (
        <Panel
            open={open}
            onOpenChange={onOpenChange}
            side="top"
            title="Search"
            showTitle={false}
            closeLabel="Close search"
        >
            <div className="px-s4 pb-s6 md:px-s6" role="search">
                <label
                    htmlFor={inputId}
                    className="flex h-16 items-center gap-s3 border-b border-edge focus-within:border-black focus-within:shadow-[0_1px_0_var(--color-black)]"
                >
                    <Search
                        aria-hidden="true"
                        className="size-5"
                        strokeWidth={1.5}
                    />
                    <span className="sr-only">Search products</span>
                    <input
                        id={inputId}
                        type="search"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        placeholder="Search"
                        autoComplete="off"
                        className="min-w-0 flex-1 bg-transparent font-sans text-title-sm outline-none placeholder:text-ink-muted [&::-webkit-search-cancel-button]:hidden"
                    />
                    {query && (
                        <IconButton
                            icon={X}
                            label="Clear search"
                            onClick={() => setQuery('')}
                        />
                    )}
                </label>

                <div className="grid gap-s5 pt-s5 md:grid-cols-[200px_1fr] md:gap-s6">
                    <div>
                        <p className="text-small text-ink-muted">Suggestions</p>
                        {SUGGESTIONS.map((suggestion) => (
                            <button
                                key={suggestion}
                                type="button"
                                onClick={() => setQuery(suggestion)}
                                className="block min-h-11 text-left text-ui hover:underline hover:underline-offset-4"
                            >
                                {suggestion}
                            </button>
                        ))}
                    </div>
                    <div aria-live="polite">
                        <p className="text-small text-ink-muted">{message}</p>
                        <div className="grid grid-cols-2 gap-s4 pt-s3 md:grid-cols-[repeat(4,minmax(0,150px))]">
                            {results.slice(0, 4).map((product) => {
                                const image = product.colours[0]?.image;

                                return (
                                    <Link
                                        key={product.id}
                                        href={product.url}
                                        onClick={close}
                                        className="grid gap-s1"
                                    >
                                        {image ? (
                                            <ProductImage
                                                image={image}
                                                sizes="150px"
                                                className="mb-s2 aspect-3/4 w-full"
                                            />
                                        ) : (
                                            <span className="mb-s2 aspect-3/4 bg-beige" />
                                        )}
                                        <span className="text-ui">
                                            {product.name}
                                        </span>
                                        <span className="text-small tabular-nums">
                                            {product.priceFormatted}
                                        </span>
                                    </Link>
                                );
                            })}
                        </div>
                        {searching && results.length > 0 && (
                            <Link
                                href={products.index.url()}
                                onClick={close}
                                className="mt-s4 inline-block py-s3 text-ui link-underline"
                            >
                                See all clothing
                            </Link>
                        )}
                    </div>
                </div>
            </div>
        </Panel>
    );
}
