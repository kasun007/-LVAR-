import { Head, Link } from '@inertiajs/react';

import { DataTable } from '@/components/admin/data-table';
import { PageHeader } from '@/components/admin/page-header';
import { StatusText } from '@/components/admin/status-text';
import { Button } from '@/components/ui/button';
import type { LowStockRow, OrderRow } from '@/types';

type OverviewProps = {
    figures: {
        salesToday: string;
        ordersToPack: number;
        averageOrder: string;
        lowStock: number;
        unreadMessages: number;
    };
    recentOrders: OrderRow[];
    lowStock: LowStockRow[];
};

/** The admin overview (picture 08). */
export default function Overview({
    figures,
    recentOrders,
    lowStock,
}: OverviewProps) {
    const tiles = [
        ['Sales today', figures.salesToday],
        ['Orders to pack', String(figures.ordersToPack)],
        ['Average order, last 30 days', figures.averageOrder],
        ['Low stock items', String(figures.lowStock)],
    ];

    return (
        <>
            <Head title="Overview" />
            <PageHeader
                title="Overview"
                actions={
                    <Button asChild size="sm">
                        <Link href="/admin/products/create">Add product</Link>
                    </Button>
                }
            />

            <dl className="mb-s6 grid grid-cols-2 border-y border-hairline lg:grid-cols-4">
                {tiles.map(([label, value], index) => (
                    <div
                        key={label}
                        className={
                            index % 2 === 1 || index > 1
                                ? 'border-hairline py-s5 pl-s5 lg:border-l'
                                : 'py-s5 pr-s5'
                        }
                    >
                        <dt className="text-small text-ink-muted">{label}</dt>
                        <dd className="font-serif text-title-sm tabular-nums">
                            {value}
                        </dd>
                    </div>
                ))}
            </dl>

            {figures.unreadMessages > 0 && (
                <p className="mb-s6 text-small">
                    <Link href="/admin/messages" className="link-underline">
                        {figures.unreadMessages} new{' '}
                        {figures.unreadMessages === 1 ? 'message' : 'messages'}{' '}
                        from the contact form
                    </Link>
                </p>
            )}

            <div className="grid gap-s6 lg:grid-cols-[minmax(0,1fr)_300px]">
                <section>
                    <div className="mb-s4 flex items-baseline justify-between">
                        <h2 className="font-serif text-title-sm">
                            Recent orders
                        </h2>
                        <Link
                            href="/admin/orders"
                            className="py-s3 text-small link-underline"
                        >
                            All orders
                        </Link>
                    </div>
                    <DataTable
                        caption="Recent orders"
                        rows={recentOrders}
                        rowKey={(row) => row.number}
                        empty="No orders yet."
                        columns={[
                            {
                                key: 'number',
                                label: 'Order',
                                render: (row) => (
                                    <Link
                                        href={row.url}
                                        className="underline-offset-4 hover:underline"
                                    >
                                        {row.number}
                                    </Link>
                                ),
                            },
                            {
                                key: 'date',
                                label: 'Date',
                                render: (row) => row.date,
                            },
                            {
                                key: 'customer',
                                label: 'Customer',
                                render: (row) => row.customer,
                            },
                            {
                                key: 'status',
                                label: 'Status',
                                render: (row) => (
                                    <StatusText
                                        value={row.status}
                                        label={row.statusLabel}
                                    />
                                ),
                            },
                            {
                                key: 'total',
                                label: 'Total',
                                numeric: true,
                                render: (row) => row.total,
                            },
                        ]}
                    />
                </section>
                <section>
                    <div className="mb-s4 flex items-baseline justify-between">
                        <h2 className="font-serif text-title-sm">Low stock</h2>
                        <Link
                            href="/admin/inventory"
                            className="py-s3 text-small link-underline"
                        >
                            Inventory
                        </Link>
                    </div>
                    {lowStock.length === 0 ? (
                        <p className="text-small text-ink-muted">
                            Everything is well stocked.
                        </p>
                    ) : (
                        <ul>
                            {lowStock.map((row) => (
                                <li
                                    key={row.id}
                                    className="grid grid-cols-[44px_1fr_auto] items-center gap-s3 border-b border-hairline py-2.5"
                                >
                                    {row.imageUrl ? (
                                        <img
                                            src={row.imageUrl}
                                            alt=""
                                            className="aspect-3/4 w-11 object-cover"
                                        />
                                    ) : (
                                        <span className="aspect-3/4 w-11 bg-beige" />
                                    )}
                                    <Link
                                        href={row.editUrl}
                                        className="text-small hover:underline"
                                    >
                                        {row.product}
                                        <br />
                                        <span className="text-ink-muted">
                                            Size {row.size}, {row.stock} left
                                        </span>
                                    </Link>
                                    <StatusText value={row.status} />
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}
