import { Head, Link, useForm } from '@inertiajs/react';

import { PageHeader } from '@/components/admin/page-header';
import { StatusText } from '@/components/admin/status-text';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import type { Option, OrderView } from '@/types';

type AdminOrder = OrderView & {
    phone: string;
    customerUrl: string | null;
    payment: {
        gateway: string;
        status: string;
        reference: string | null;
    } | null;
    next: Option[];
    history: { status: string; by: string; note: string | null; at: string }[];
};

/** ADM-8: one order, its history, and the status changes allowed next. */
export default function OrderShow({ order }: { order: AdminOrder }) {
    const form = useForm({ status: '', note: '', restock: false });

    const move = (status: string) => {
        form.transform((data) => ({ ...data, status }));
        form.put(`/admin/orders/${order.number}/status`, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const returning = order.next.some((option) => option.value === 'returned');

    return (
        <>
            <Head title={`Order ${order.number}`} />
            <Link
                href="/admin/orders"
                className="mb-s4 inline-block py-s2 text-small link-underline"
            >
                All orders
            </Link>
            <PageHeader
                title={`Order ${order.number}`}
                actions={
                    <StatusText
                        value={order.status}
                        label={order.statusLabel}
                    />
                }
            />

            <div className="grid gap-s7 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div className="grid content-start gap-s6">
                    <section>
                        <h2 className="mb-s3 font-serif text-title-sm">
                            Items
                        </h2>
                        <ul className="border-t border-hairline">
                            {order.items.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex justify-between gap-s4 border-b border-hairline py-s3 text-small"
                                >
                                    <span>
                                        {item.name}
                                        <span className="text-ink-muted">
                                            {' '}
                                            · {item.colour}, size {item.size} ·{' '}
                                            {item.quantity} ×{' '}
                                            {item.unitPriceFormatted}
                                        </span>
                                    </span>
                                    <span className="tabular-nums">
                                        {item.totalFormatted}
                                    </span>
                                </li>
                            ))}
                        </ul>
                        <dl className="grid gap-s1 pt-s3 text-small">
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
                            <div className="flex justify-between text-ui">
                                <dt>Total</dt>
                                <dd className="tabular-nums">
                                    {order.totalFormatted}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section>
                        <h2 className="mb-s3 font-serif text-title-sm">
                            History
                        </h2>
                        <ol className="grid gap-s3 border-l border-hairline pl-s4">
                            {order.history.map((event, index) => (
                                <li key={index} className="text-small">
                                    <span className="text-ui">
                                        {event.status}
                                    </span>
                                    <span className="text-ink-muted">
                                        {' '}
                                        · {event.at} · {event.by}
                                    </span>
                                    {event.note && (
                                        <p className="text-ink-muted">
                                            {event.note}
                                        </p>
                                    )}
                                </li>
                            ))}
                        </ol>
                    </section>
                </div>

                <aside className="grid content-start gap-s6">
                    <section className="grid gap-s3 bg-ivory p-s5">
                        <h2 className="text-ui">Change status</h2>
                        {order.next.length === 0 ? (
                            <p className="text-small text-ink-muted">
                                This order is {order.statusLabel.toLowerCase()};
                                its status cannot change.
                            </p>
                        ) : (
                            <>
                                <Field
                                    label="Note for the history"
                                    optional
                                    value={form.data.note}
                                    onChange={(event) =>
                                        form.setData('note', event.target.value)
                                    }
                                    error={form.errors.note}
                                />
                                {returning && (
                                    <label className="flex min-h-11 items-center gap-s3 text-small">
                                        <input
                                            type="checkbox"
                                            checked={form.data.restock}
                                            onChange={(event) =>
                                                form.setData(
                                                    'restock',
                                                    event.target.checked,
                                                )
                                            }
                                            className="size-[18px] accent-black"
                                        />
                                        If returned, put the pieces back in
                                        stock
                                    </label>
                                )}
                                {form.errors.status && (
                                    <p className="text-small text-danger">
                                        {form.errors.status}
                                    </p>
                                )}
                                <div className="grid gap-s2">
                                    {order.next.map((option) => (
                                        <Button
                                            key={option.value}
                                            size="sm"
                                            variant={
                                                option.value === 'cancelled'
                                                    ? 'secondary'
                                                    : 'primary'
                                            }
                                            disabled={form.processing}
                                            onClick={() => {
                                                if (
                                                    option.value !==
                                                        'cancelled' ||
                                                    window.confirm(
                                                        'Cancel this order and return its stock?',
                                                    )
                                                ) {
                                                    move(option.value);
                                                }
                                            }}
                                        >
                                            Mark as {option.label.toLowerCase()}
                                        </Button>
                                    ))}
                                </div>
                            </>
                        )}
                    </section>

                    <section className="grid gap-s2 text-small">
                        <h2 className="text-ui">Customer</h2>
                        <p>
                            {order.customerUrl ? (
                                <Link
                                    href={order.customerUrl}
                                    className="underline underline-offset-4"
                                >
                                    {order.name}
                                </Link>
                            ) : (
                                `${order.name} (guest)`
                            )}
                            <br />
                            {order.email}
                            <br />
                            {order.phone}
                        </p>
                        <h2 className="mt-s3 text-ui">Delivery</h2>
                        <address className="not-italic">
                            {order.address.map((line) => (
                                <span key={line} className="block">
                                    {line}
                                </span>
                            ))}
                        </address>
                        <h2 className="mt-s3 text-ui">Payment</h2>
                        <p>
                            {order.paymentMethod}
                            {order.payment && (
                                <>
                                    <br />
                                    <span className="text-ink-muted">
                                        {order.payment.status.replace('_', ' ')}
                                        {order.payment.reference &&
                                            ` · ${order.payment.reference}`}
                                    </span>
                                </>
                            )}
                        </p>
                    </section>
                </aside>
            </div>
        </>
    );
}
