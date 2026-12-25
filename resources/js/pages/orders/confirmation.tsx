import { Head, Link, router } from '@inertiajs/react';
import { useEffect } from 'react';

import { Button } from '@/components/ui/button';
import products from '@/routes/products';
import type { OrderView } from '@/types';

const POLL_EVERY = 3000;
const POLL_FOR = 3 * 60 * 1000;

/**
 * CHK-8: order number, items, total and address. While a card payment is
 * unconfirmed it says so and asks the server again every few seconds: this
 * page never decides that a payment succeeded (DESIGN section 5).
 */
export default function OrderConfirmation({
    order,
    retryUrl,
}: {
    order: OrderView;
    retryUrl: string;
}) {
    const failed =
        order.status === 'payment_pending' &&
        (order.paymentStatus === 'failed' ||
            order.paymentStatus === 'cancelled');
    const confirming = order.status === 'payment_pending' && !failed;

    useEffect(() => {
        if (!confirming) {
            return;
        }

        const started = Date.now();
        const timer = window.setInterval(() => {
            if (Date.now() - started > POLL_FOR) {
                window.clearInterval(timer);

                return;
            }

            router.reload({ only: ['order'] });
        }, POLL_EVERY);

        return () => window.clearInterval(timer);
    }, [confirming]);

    const heading = failed
        ? "Your payment didn't go through"
        : confirming
          ? 'Confirming your payment'
          : order.status === 'cancelled'
            ? 'This order was cancelled'
            : 'Thank you for your order';

    return (
        <>
            <Head title={`Order ${order.number}`} />
            <div className="mx-auto max-w-[760px] px-s4 pt-s6 pb-s8 md:pt-s7">
                <p className="text-caps text-ink-muted uppercase">
                    Order {order.number}
                </p>
                <h1 className="mt-s3 font-serif text-title">{heading}</h1>

                <div
                    aria-live="polite"
                    className="mt-s4 text-lead text-ink-muted"
                >
                    {failed ? (
                        <div className="grid justify-items-start gap-s4">
                            <p>Your bag is saved, so you can try again.</p>
                            <Button onClick={() => router.post(retryUrl)}>
                                Try again
                            </Button>
                        </div>
                    ) : confirming ? (
                        <p>
                            This usually takes a few seconds. You can keep this
                            page open; it updates by itself.
                        </p>
                    ) : order.status === 'cancelled' ? (
                        <p>
                            Nothing will be charged. Any stock held for this
                            order has been released.
                        </p>
                    ) : (
                        <p>We have sent a confirmation to {order.email}.</p>
                    )}
                </div>

                <section className="mt-s7 border-t border-hairline">
                    <h2 className="sr-only">Items</h2>
                    <ul>
                        {order.items.map((item) => (
                            <li
                                key={item.id}
                                className="flex justify-between gap-s4 border-b border-hairline py-s4"
                            >
                                <div>
                                    <p className="text-ui">{item.name}</p>
                                    <p className="text-small text-ink-muted">
                                        {item.colour}, size {item.size},
                                        quantity {item.quantity}
                                    </p>
                                </div>
                                <p className="text-ui tabular-nums">
                                    {item.totalFormatted}
                                </p>
                            </li>
                        ))}
                    </ul>
                    <dl className="grid gap-s2 pt-s4">
                        <div className="flex justify-between text-small">
                            <dt>Subtotal</dt>
                            <dd className="tabular-nums">
                                {order.subtotalFormatted}
                            </dd>
                        </div>
                        <div className="flex justify-between text-small">
                            <dt>{order.shippingMethod}</dt>
                            <dd className="tabular-nums">
                                {order.shippingFormatted}
                            </dd>
                        </div>
                        <div className="mt-s2 flex justify-between border-t border-edge pt-s3 text-ui">
                            <dt>Total</dt>
                            <dd className="tabular-nums">
                                {order.totalFormatted}
                            </dd>
                        </div>
                    </dl>
                </section>

                <section className="mt-s7 grid gap-s6 md:grid-cols-2">
                    <div>
                        <h2 className="mb-s2 text-small text-ink-muted">
                            Delivering to
                        </h2>
                        <address className="text-body not-italic">
                            {order.name}
                            {order.address.map((line) => (
                                <span key={line} className="block">
                                    {line}
                                </span>
                            ))}
                        </address>
                    </div>
                    <div>
                        <h2 className="mb-s2 text-small text-ink-muted">
                            Payment
                        </h2>
                        <p className="text-body">{order.paymentMethod}</p>
                        <p className="text-small text-ink-muted">
                            Status: {order.statusLabel}
                        </p>
                    </div>
                </section>

                <Link
                    href={products.newArrivals.url()}
                    className="mt-s7 inline-block py-s3 text-ui link-underline"
                >
                    Continue shopping
                </Link>
            </div>
        </>
    );
}
