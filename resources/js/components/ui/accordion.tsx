import { Plus } from 'lucide-react';
import type { ReactNode } from 'react';

type AccordionProps = {
    items: { title: string; body: ReactNode }[];
    /** Which item starts open, if any. */
    open?: number;
};

/**
 * Sections that open and close (PDP-7). Native <details> elements: they
 * work with a keyboard and a screen reader without any script.
 */
export function Accordion({ items, open }: AccordionProps) {
    return (
        <div className="border-t border-hairline">
            {items.map((item, index) => (
                <details
                    key={item.title}
                    open={index === open}
                    className="group border-b border-hairline"
                >
                    <summary className="flex min-h-15 cursor-pointer list-none items-center justify-between text-ui [&::-webkit-details-marker]:hidden">
                        {item.title}
                        <Plus
                            aria-hidden="true"
                            strokeWidth={1.5}
                            className="size-[18px] transition-transform duration-300 group-open:rotate-45"
                        />
                    </summary>
                    <div className="max-w-[62ch] pb-s5 text-body text-ink-muted">
                        {item.body}
                    </div>
                </details>
            ))}
        </div>
    );
}
