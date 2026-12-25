import { ChevronDown } from 'lucide-react';
import { useState } from 'react';

import { OrderTotals } from '@/components/bag/order-totals';
import { ProductImage } from '@/components/product/product-image';
import { cn } from '@/lib/utils';
import type { BagLine } from '@/types';

type OrderSummaryProps = {
    lines: BagLine[];
    subtotal: string;
    shipping: string | null;
    shippingLabel?: string;
    total: string;
};

/**
 * CHK-5: the order in LKR, matching the bag. On phones it folds to one line
 * with the total, and opens on request (picture 07).
 */
export function OrderSummary({
    lines,
    subtotal,
    shipping,
    shippingLabel,
    total,
}: OrderSummaryProps) {
    const [open, setOpen] = useState(false);

    return (
        <aside className="bg-ivory">
            <button
                type="button"
                aria-expanded={open}
                onClick={() => setOpen((value) => !value)}
                className="flex h-control w-full items-center justify-between px-s4 text-ui md:hidden"
            >
                <span className="flex items-center gap-s2">
                    {open ? 'Hide order summary' : 'Show order summary'}
                    <ChevronDown
                        aria-hidden="true"
                        className={cn(
                            'size-4 transition-transform',
                            open && 'rotate-180',
                        )}
                    />
                </span>
                <span className="tabular-nums">{total}</span>
            </button>
            <div
                className={cn(
                    'px-s4 pb-s5 md:block md:px-s6 md:pt-s7',
                    open ? 'block' : 'hidden',
                )}
            >
                <h2 className="mb-s5 hidden font-serif text-title-sm md:block">
                    Order summary
                </h2>
                <ul>
                    {lines.map((line) => (
                        <li
                            key={line.id}
                            className="grid grid-cols-[72px_1fr_auto] gap-s4 border-b border-hairline py-s5 first:pt-0"
                        >
                            {line.image ? (
                                <ProductImage
                                    image={line.image}
                                    sizes="72px"
                                    alt=""
                                    className="aspect-3/4 w-full"
                                />
                            ) : (
                                <span className="aspect-3/4 bg-beige" />
                            )}
                            <div>
                                <p className="text-ui">{line.name}</p>
                                <p className="text-small text-ink-muted">
                                    {line.colour}, size {line.size}
                                    <br />
                                    Quantity {line.quantity}
                                </p>
                            </div>
                            <span className="text-small tabular-nums">
                                {line.totalFormatted}
                            </span>
                        </li>
                    ))}
                </ul>
                <div className="pt-s5">
                    <OrderTotals
                        subtotal={subtotal}
                        shipping={shipping}
                        shippingLabel={shippingLabel}
                        total={total}
                    />
                </div>
            </div>
        </aside>
    );
}
