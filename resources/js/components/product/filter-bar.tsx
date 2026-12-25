import { ChevronDown } from 'lucide-react';
import { useId } from 'react';

import type { Category, SortOption } from '@/types';

type FilterBarProps = {
    categories: Category[];
    category: string | null;
    sort: string;
    sorts: SortOption[];
    total: number;
    onCategory: (slug: string | null) => void;
    onSort: (sort: string) => void;
};

/** Category filters, the result count and sorting (CAT-6, CAT-7). */
export function FilterBar({
    categories,
    category,
    sort,
    sorts,
    total,
    onCategory,
    onSort,
}: FilterBarProps) {
    const sortId = useId();
    const options = [{ name: 'All products', slug: null }, ...categories];

    return (
        <div className="flex flex-col border-b border-hairline lg:flex-row lg:items-center lg:justify-between lg:gap-s5">
            <div
                role="group"
                aria-label="Category"
                className="-mx-s4 flex [scrollbar-width:none] gap-s5 overflow-x-auto px-s4 lg:mx-0 lg:px-0"
            >
                {options.map((option) => (
                    <button
                        key={option.slug ?? 'all'}
                        type="button"
                        aria-pressed={option.slug === category}
                        onClick={() => onCategory(option.slug)}
                        className="h-14 border-b-2 border-transparent text-ui whitespace-nowrap text-ink-muted hover:text-charcoal focus-visible:outline-offset-[-2px] aria-pressed:border-black aria-pressed:text-charcoal"
                    >
                        {option.name}
                    </button>
                ))}
            </div>
            <div className="flex items-center justify-between gap-s5 text-small">
                <p aria-live="polite" className="text-ink-muted">
                    {total} {total === 1 ? 'piece' : 'pieces'}
                </p>
                <label htmlFor={sortId} className="flex items-center gap-s2">
                    Sort by
                    <span className="relative">
                        <select
                            id={sortId}
                            value={sort}
                            onChange={(event) => onSort(event.target.value)}
                            className="h-control-sm cursor-pointer appearance-none bg-transparent pr-s6 pl-s1 text-small"
                        >
                            {sorts.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                        <ChevronDown
                            aria-hidden="true"
                            className="pointer-events-none absolute top-1/2 right-s1 size-4 -translate-y-1/2"
                        />
                    </span>
                </label>
            </div>
        </div>
    );
}
