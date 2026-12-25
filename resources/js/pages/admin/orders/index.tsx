import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';

import { DataTable } from '@/components/admin/data-table';
import { PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import { StatusText } from '@/components/admin/status-text';
import { Button } from '@/components/ui/button';
import { Field, SelectField } from '@/components/ui/field';
import type { Option, OrderRow, Paginated } from '@/types';

type Filters = {
    search: string;
    status: string | null;
    from: string | null;
    to: string | null;
};

/** ADM-7: orders searched and filtered by status and date. */
export default function Orders({
    orders,
    filters,
    statuses,
}: {
    orders: Paginated<OrderRow>;
    filters: Filters;
    statuses: Option[];
}) {
    const [form, setForm] = useState({
        search: filters.search,
        status: filters.status ?? '',
        from: filters.from ?? '',
        to: filters.to ?? '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const query = Object.fromEntries(
            Object.entries(form).filter(([, value]) => value !== ''),
        );
        router.get('/admin/orders', query, { preserveState: true });
    };

    return (
        <>
            <Head title="Orders" />
            <PageHeader title="Orders" />
            <form
                onSubmit={submit}
                role="search"
                className="mb-s6 grid items-end gap-s4 md:grid-cols-[2fr_1fr_1fr_1fr_auto]"
            >
                <Field
                    label="Search"
                    placeholder="Order number, name, email or phone"
                    value={form.search}
                    onChange={(event) =>
                        setForm({ ...form, search: event.target.value })
                    }
                />
                <SelectField
                    label="Status"
                    placeholder="All statuses"
                    value={form.status}
                    options={statuses}
                    onChange={(event) =>
                        setForm({ ...form, status: event.target.value })
                    }
                />
                <Field
                    label="From"
                    type="date"
                    value={form.from}
                    onChange={(event) =>
                        setForm({ ...form, from: event.target.value })
                    }
                />
                <Field
                    label="To"
                    type="date"
                    value={form.to}
                    onChange={(event) =>
                        setForm({ ...form, to: event.target.value })
                    }
                />
                <Button type="submit" variant="secondary">
                    Filter
                </Button>
            </form>
            <DataTable
                caption="Orders"
                rows={orders.data}
                rowKey={(row) => row.number}
                empty="No orders match."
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
                    { key: 'date', label: 'Date', render: (row) => row.date },
                    {
                        key: 'customer',
                        label: 'Customer',
                        render: (row) => row.customer,
                    },
                    {
                        key: 'payment',
                        label: 'Payment',
                        render: (row) => row.paymentMethod,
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
            <Pagination
                links={orders.links}
                total={orders.total}
                label="orders"
            />
        </>
    );
}
