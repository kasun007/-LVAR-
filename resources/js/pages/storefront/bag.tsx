import { Head, Link, usePage } from '@inertiajs/react';

import { BagLine } from '@/components/bag/bag-line';
import { OrderTotals } from '@/components/bag/order-totals';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/ui/empty-state';
import products from '@/routes/products';

/** The bag as a page, for links such as "Return to bag" from checkout. */
export default function BagPage() {
    const { bag } = usePage().props;
    const canCheckOut =
        bag.lines.length > 0 && bag.lines.every((line) => line.available);

    return (
        <>
            <Head title="Your bag" />
            <div className="mx-auto max-w-container px-s4 pt-s6 pb-s7 md:px-s6 md:pt-s7 md:pb-s8">
                <h1 className="mb-s6 font-serif text-display-lg">Your bag</h1>
                {bag.lines.length === 0 ? (
                    <EmptyState
                        kind="bag"
                        action={{
                            label: 'Shop new arrivals',
                            href: products.newArrivals.url(),
                        }}
                    />
                ) : (
                    <div className="grid items-start gap-s6 lg:grid-cols-[minmax(0,1fr)_380px]">
                        <ul className="border-t border-hairline">
                            {bag.lines.map((line) => (
                                <BagLine key={line.id} line={line} />
                            ))}
                        </ul>
                        <aside className="grid gap-s4 bg-ivory p-s5 lg:sticky lg:top-24">
                            <OrderTotals
                                subtotal={bag.subtotalFormatted}
                                shipping={bag.shippingFormatted}
                                total={bag.totalFormatted}
                            />
                            {canCheckOut ? (
                                <Button asChild full>
                                    <Link href="/checkout">
                                        Proceed to checkout
                                    </Link>
                                </Button>
                            ) : (
                                <Button full disabled>
                                    Proceed to checkout
                                </Button>
                            )}
                            <Button
                                asChild
                                full
                                variant="quiet"
                                className="h-control-sm"
                            >
                                <Link href={products.index.url()}>
                                    Continue shopping
                                </Link>
                            </Button>
                        </aside>
                    </div>
                )}
            </div>
        </>
    );
}
