import { Search } from 'lucide-react';
import { useId, useState } from 'react';

import { Panel } from '@/components/ui/panel';

type SearchPanelProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/*
 * Opens from the top (NAV-2). Phase 0 draws the field; phase 4 adds the
 * product suggestions that appear while typing (CAT-9).
 */
export function SearchPanel({ open, onOpenChange }: SearchPanelProps) {
    const [query, setQuery] = useState('');
    const inputId = useId();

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
                        className="min-w-0 flex-1 bg-transparent font-sans text-title-sm outline-none placeholder:text-ink-muted"
                    />
                </label>
                <p
                    aria-live="polite"
                    className="pt-s5 text-small text-ink-muted"
                >
                    Start typing to see products.
                </p>
            </div>
        </Panel>
    );
}
