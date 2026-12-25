import { Head, Link } from '@inertiajs/react';

import { DataTable } from '@/components/admin/data-table';
import { PageHeader } from '@/components/admin/page-header';
import { StatusText } from '@/components/admin/status-text';
import type { OrderRow } from '@/types';

type Customer = {
    name: string;
    email: string;
    phone: string | null;
    since: string | null;
    orders: number;
    spent: string;
};

/** ADM-10: a customer's contact details and past orders. */
export default function CustomerShow({
    customer,
    orders,
}: {
    customer: Customer;
    orders: OrderRow[];
}) {
    return (
        <>
            <Head title={customer.name} />
            <Link
                href="/admin/customers"
                className="mb-s4 inline-block py-s2 text-small link-underline"
            >
                All customers
            </Link>
            <PageHeader title={customer.name} />
            <dl className="mb-s7 grid gap-s4 text-small md:grid-cols-4">
                <div>
                    <dt className="text-ink-muted">Email</dt>
                    <dd>
                        <a
                            href={`mailto:${customer.email}`}
                            className="underline underline-offset-4"
                        >
                            {customer.email}
                        </a>
                    </dd>
                </div>
                <div>
                    <dt className="text-ink-muted">Phone</dt>
                    <dd>{customer.phone ?? '–'}</dd>
                </div>
                <div>
                    <dt className="text-ink-muted">Customer since</dt>
                    <dd>{customer.since}</dd>
                </div>
                <div>
                    <dt className="text-ink-muted">Orders and spending</dt>
                    <dd>
                        {customer.orders} orders · {customer.spent}
                    </dd>
                </div>
            </dl>
            <h2 className="mb-s4 font-serif text-title-sm">Orders</h2>
            <DataTable
                caption={`Orders from ${customer.name}`}
                rows={orders}
                rowKey={(row) => row.number}
                empty="No orders yet."
                columns={[
                    {
                        key: 'number',
                        label: 'Order',
                        render: (row) => (
                            <Link href={row.url} className="hover:underline">
                                {row.number}
                            </Link>
                        ),
                    },
                    { key: 'date', label: 'Date', render: (row) => row.date },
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
        </>
    );
}
