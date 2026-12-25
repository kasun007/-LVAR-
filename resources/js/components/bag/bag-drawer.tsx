import { Link } from '@inertiajs/react';

import { BagLine } from '@/components/bag/bag-line';
import { OrderTotals } from '@/components/bag/order-totals';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/ui/empty-state';
import { Panel } from '@/components/ui/panel';
import products from '@/routes/products';
import type { Bag } from '@/types';

type BagDrawerProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    bag: Bag;
    checkoutHref: string;
};

/**
 * BAG-1 to BAG-4, BAG-7: slides in from the right and fills the screen on
 * phones. Lines, totals, and the ways onward.
 */
export function BagDrawer({
    open,
    onOpenChange,
    bag,
    checkoutHref,
}: BagDrawerProps) {
    const close = () => onOpenChange(false);
    const canCheckOut =
        bag.lines.length > 0 && bag.lines.every((line) => line.available);

    return (
        <Panel
            open={open}
            onOpenChange={onOpenChange}
            side="right"
            title={bag.count > 0 ? `Your bag (${bag.count})` : 'Your bag'}
            closeLabel="Close bag"
        >
            {bag.lines.length === 0 ? (
                <div className="my-auto">
                    <EmptyState
                        kind="bag"
                        action={{
                            label: 'Shop new arrivals',
                            href: products.newArrivals.url(),
                        }}
                        onNavigate={close}
                    />
                </div>
            ) : (
                <>
                    <ul className="flex-1 overflow-y-auto px-s5">
                        {bag.lines.map((line) => (
                            <BagLine
                                key={line.id}
                                line={line}
                                onNavigate={close}
                            />
                        ))}
                    </ul>
                    <footer className="grid gap-s4 bg-ivory px-s5 pt-s5 pb-s3">
                        <OrderTotals
                            subtotal={bag.subtotalFormatted}
                            shipping={bag.shippingFormatted}
                            total={bag.totalFormatted}
                        />
                        {canCheckOut ? (
                            <Button asChild full>
                                <Link href={checkoutHref} onClick={close}>
                                    Proceed to checkout
                                </Link>
                            </Button>
                        ) : (
                            <Button full disabled>
                                Proceed to checkout
                            </Button>
                        )}
                        <Button
                            full
                            variant="quiet"
                            onClick={close}
                            className="h-control-sm"
                        >
                            Continue shopping
                        </Button>
                    </footer>
                </>
            )}
        </Panel>
    );
}
