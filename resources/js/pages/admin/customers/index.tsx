import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

import { DataTable } from '@/components/admin/data-table';
import { PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    orders: number;
    spent: string;
    url: string;
};

/** ADM-10: customers with their contact details. */
export default function Customers({
    customers,
    filters,
}: {
    customers: Paginated<Row>;
    filters: { search: string };
}) {
    const [search, setSearch] = useState(filters.search);

    return (
        <>
            <Head title="Customers" />
            <PageHeader
                title="Customers"
                actions={
                    <Button asChild size="sm" variant="secondary">
                        {/* Asks for the password again first (DESIGN section 7). */}
                        <a href="/admin/customers/export">Export customers</a>
                    </Button>
                }
            />
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    router.get('/admin/customers', search ? { search } : {}, {
                        preserveState: true,
                    });
                }}
                role="search"
                className="mb-s6 grid max-w-[640px] items-end gap-s4 md:grid-cols-[1fr_auto]"
            >
                <Field
                    label="Search"
                    placeholder="Name, email or phone"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                />
                <Button type="submit" variant="secondary">
                    Search
                </Button>
            </form>
            <DataTable
                caption="Customers"
                rows={customers.data}
                rowKey={(row) => row.id}
                empty="No customers match."
                columns={[
                    {
                        key: 'name',
                        label: 'Name',
                        render: (row) => (
                            <Link href={row.url} className="hover:underline">
                                {row.name}
                            </Link>
                        ),
                    },
                    {
                        key: 'email',
                        label: 'Email',
                        render: (row) => row.email,
                    },
                    {
                        key: 'phone',
                        label: 'Phone',
                        render: (row) => row.phone ?? '–',
                    },
                    {
                        key: 'orders',
                        label: 'Orders',
                        numeric: true,
                        render: (row) => row.orders,
                    },
                    {
                        key: 'spent',
                        label: 'Spent',
                        numeric: true,
                        render: (row) => row.spent,
                    },
                ]}
            />
            <Pagination
                links={customers.links}
                total={customers.total}
                label="customers"
            />
        </>
    );
}
