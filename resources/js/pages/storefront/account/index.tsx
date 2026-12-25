import { Head, Link, useForm, usePage } from '@inertiajs/react';

import { StatusText } from '@/components/admin/status-text';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import type { OrderView } from '@/types';

type AccountProps = {
    profile: { name: string; email: string; phone: string };
    orders: (OrderView & { url: string })[];
};

/** PAGE-6: profile and order history. */
export default function Account({ profile, orders }: AccountProps) {
    const { status } = usePage().props;
    const form = useForm({ name: profile.name, phone: profile.phone });

    return (
        <>
            <Head title="My account" />
            <div className="mx-auto max-w-container px-s4 pt-s6 pb-s8 md:px-s6 md:pt-s7">
                <h1 className="mb-s6 font-serif text-display-lg">My account</h1>
                {status && (
                    <p
                        role="status"
                        className="mb-s6 border-l-2 border-success bg-ivory px-s4 py-s3 text-small"
                    >
                        {status}
                    </p>
                )}

                <div className="grid items-start gap-s7 lg:grid-cols-[minmax(0,1fr)_360px]">
                    <section>
                        <h2 className="mb-s4 font-serif text-title-sm">
                            Your orders
                        </h2>
                        {orders.length === 0 ? (
                            <p className="text-body text-ink-muted">
                                No orders yet.{' '}
                                <Link
                                    href="/new-arrivals"
                                    className="underline underline-offset-4"
                                >
                                    Shop new arrivals
                                </Link>
                            </p>
                        ) : (
                            <ul className="border-t border-hairline">
                                {orders.map((order) => (
                                    <li key={order.number}>
                                        <Link
                                            href={order.url}
                                            className="grid grid-cols-[1fr_auto] gap-s2 border-b border-hairline py-s4 hover:bg-ivory md:grid-cols-[1fr_auto_auto] md:gap-s5"
                                        >
                                            <span>
                                                <span className="text-ui">
                                                    {order.number}
                                                </span>
                                                <span className="block text-small text-ink-muted">
                                                    {order.placedAt} ·{' '}
                                                    {order.items.length}{' '}
                                                    {order.items.length === 1
                                                        ? 'piece'
                                                        : 'pieces'}
                                                </span>
                                            </span>
                                            <StatusText
                                                value={order.status}
                                                label={order.statusLabel}
                                            />
                                            <span className="text-ui tabular-nums">
                                                {order.totalFormatted}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <aside className="grid gap-s5 bg-ivory p-s5">
                        <h2 className="font-serif text-title-sm">
                            Your details
                        </h2>
                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                form.put('/account', { preserveScroll: true });
                            }}
                            className="grid gap-s4"
                        >
                            <Field
                                label="Full name"
                                autoComplete="name"
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                error={form.errors.name}
                            />
                            <Field
                                label="Phone number"
                                type="tel"
                                autoComplete="tel"
                                placeholder="077 123 4567"
                                value={form.data.phone}
                                onChange={(event) =>
                                    form.setData('phone', event.target.value)
                                }
                                error={form.errors.phone}
                            />
                            <p className="text-small text-ink-muted">
                                Email: {profile.email}
                            </p>
                            <Button
                                type="submit"
                                size="sm"
                                variant="secondary"
                                disabled={form.processing}
                            >
                                Save details
                            </Button>
                        </form>
                        <div className="grid gap-s1 border-t border-hairline pt-s4 text-small">
                            <Link
                                href="/wishlist"
                                className="justify-self-start py-s2 link-underline"
                            >
                                Wishlist
                            </Link>
                            <Link
                                href="/settings/profile"
                                className="justify-self-start py-s2 link-underline"
                            >
                                Email and password
                            </Link>
                            <Link
                                href="/logout"
                                method="post"
                                as="button"
                                className="justify-self-start py-s2 link-underline"
                            >
                                Sign out
                            </Link>
                        </div>
                    </aside>
                </div>
            </div>
        </>
    );
}
