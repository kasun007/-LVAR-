import { Head, Link } from '@inertiajs/react';

import { StatusText } from '@/components/admin/status-text';
import type { OrderView } from '@/types';

/** PAGE-6, ADM-8: one past order, with the status the store set. */
export default function AccountOrder({ order }: { order: OrderView }) {
    return (
        <>
            <Head title={`Order ${order.number}`} />
            <div className="mx-auto max-w-[760px] px-s4 pt-s6 pb-s8 md:pt-s7">
                <Link
                    href="/account"
                    className="mb-s4 inline-block py-s2 text-small link-underline"
                >
                    My account
                </Link>
                <h1 className="font-serif text-title">Order {order.number}</h1>
                <p className="mt-s2 flex items-center gap-s3 text-small text-ink-muted">
                    Placed {order.placedAt}{' '}
                    <StatusText
                        value={order.status}
                        label={order.statusLabel}
                    />
                </p>

                <ul className="mt-s6 border-t border-hairline">
                    {order.items.map((item) => (
                        <li
                            key={item.id}
                            className="flex justify-between gap-s4 border-b border-hairline py-s4"
                        >
                            <span>
                                <span className="text-ui">{item.name}</span>
                                <span className="block text-small text-ink-muted">
                                    {item.colour}, size {item.size}, quantity{' '}
                                    {item.quantity}
                                </span>
                            </span>
                            <span className="text-ui tabular-nums">
                                {item.totalFormatted}
                            </span>
                        </li>
                    ))}
                </ul>
                <dl className="grid gap-s2 pt-s4 text-small">
                    <div className="flex justify-between">
                        <dt>Subtotal</dt>
                        <dd className="tabular-nums">
                            {order.subtotalFormatted}
                        </dd>
                    </div>
                    <div className="flex justify-between">
                        <dt>{order.shippingMethod}</dt>
                        <dd className="tabular-nums">
                            {order.shippingFormatted}
                        </dd>
                    </div>
                    <div className="mt-s2 flex justify-between border-t border-edge pt-s3 text-ui">
                        <dt>Total</dt>
                        <dd className="tabular-nums">{order.totalFormatted}</dd>
                    </div>
                </dl>

                <div className="mt-s7 grid gap-s6 md:grid-cols-2">
                    <section>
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
                    </section>
                    <section>
                        <h2 className="mb-s2 text-small text-ink-muted">
                            Progress
                        </h2>
                        <ol className="grid gap-s2 border-l border-hairline pl-s4 text-small">
                            {order.events.map((event, index) => (
                                <li key={index}>
                                    <span className="text-ui">
                                        {event.status}
                                    </span>
                                    <span className="block text-ink-muted">
                                        {event.at}
                                    </span>
                                </li>
                            ))}
                        </ol>
                    </section>
                </div>
            </div>
        </>
    );
}
