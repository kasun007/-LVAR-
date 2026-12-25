import { Link, router } from '@inertiajs/react';

import { ProductImage } from '@/components/product/product-image';
import { QuantityStepper } from '@/components/product/quantity-stepper';
import bag from '@/routes/bag';
import type { BagLine as Line } from '@/types';

/**
 * BAG-2: thumbnail, name, colour, size, unit price, quantity and remove.
 * Changes go to the server; the totals that come back replace the old ones.
 */
export function BagLine({
    line,
    onNavigate,
}: {
    line: Line;
    onNavigate?: () => void;
}) {
    const options = { preserveScroll: true, preserveState: true };

    return (
        <li className="grid grid-cols-[80px_1fr] gap-s4 border-b border-hairline py-s5 md:grid-cols-[96px_1fr_auto]">
            <Link
                href={line.url}
                onClick={onNavigate}
                tabIndex={-1}
                aria-hidden="true"
            >
                {line.image ? (
                    <ProductImage
                        image={line.image}
                        sizes="96px"
                        alt=""
                        className="aspect-3/4 w-full"
                    />
                ) : (
                    <span className="block aspect-3/4 bg-beige" />
                )}
            </Link>
            <div className="grid content-start gap-s1">
                <h3 className="text-ui">
                    <Link
                        href={line.url}
                        onClick={onNavigate}
                        className="hover:underline hover:underline-offset-4"
                    >
                        {line.name}
                    </Link>
                </h3>
                <p className="text-small text-ink-muted">
                    {line.colour}, size {line.size}
                </p>
                <p className="text-small tabular-nums">
                    {line.unitPriceFormatted}
                </p>
                {!line.available && (
                    <p className="text-small text-danger">
                        No longer available. Remove it to check out.
                    </p>
                )}
                <div className="flex items-center gap-s4 pt-s2">
                    {line.available && (
                        <QuantityStepper
                            value={line.quantity}
                            max={line.maxQuantity}
                            label={`Quantity of ${line.name}`}
                            onChange={(quantity) =>
                                router.patch(
                                    bag.items.update.url(line.id),
                                    { quantity },
                                    options,
                                )
                            }
                        />
                    )}
                    <button
                        type="button"
                        onClick={() =>
                            router.delete(
                                bag.items.destroy.url(line.id),
                                options,
                            )
                        }
                        aria-label={`Remove ${line.name}`}
                        className="py-s3 text-small link-underline"
                    >
                        Remove
                    </button>
                </div>
            </div>
            <p className="hidden text-ui tabular-nums md:block">
                {line.totalFormatted}
            </p>
        </li>
    );
}
