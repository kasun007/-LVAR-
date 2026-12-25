import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';

import { DataTable } from '@/components/admin/data-table';
import { PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import { StatusText } from '@/components/admin/status-text';
import { Button } from '@/components/ui/button';
import { Field, SelectField } from '@/components/ui/field';
import type { Option, Paginated } from '@/types';

type Row = {
    id: number;
    name: string;
    category: string;
    price: string;
    status: string;
    statusLabel: string;
    stock: number;
    imageUrl: string | null;
    editUrl: string;
};

/** ADM-1: every product, searchable and filterable by status. */
export default function Products({
    products,
    filters,
    statuses,
}: {
    products: Paginated<Row>;
    filters: { search: string; status: string | null };
    statuses: Option[];
}) {
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status ?? '');

    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            '/admin/products',
            Object.fromEntries(
                Object.entries({ search, status }).filter(
                    ([, value]) => value !== '',
                ),
            ),
            { preserveState: true },
        );
    };

    return (
        <>
            <Head title="Products" />
            <PageHeader
                title="Products"
                actions={
                    <Button asChild size="sm">
                        <Link href="/admin/products/create">Add product</Link>
                    </Button>
                }
            />
            <form
                onSubmit={submit}
                role="search"
                className="mb-s6 grid items-end gap-s4 md:grid-cols-[2fr_1fr_auto]"
            >
                <Field
                    label="Search"
                    placeholder="Product name"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                />
                <SelectField
                    label="Visibility"
                    placeholder="All"
                    value={status}
                    options={statuses}
                    onChange={(event) => setStatus(event.target.value)}
                />
                <Button type="submit" variant="secondary">
                    Filter
                </Button>
            </form>
            <DataTable
                caption="Products"
                rows={products.data}
                rowKey={(row) => row.id}
                empty="No products match."
                columns={[
                    {
                        key: 'name',
                        label: 'Product',
                        render: (row) => (
                            <Link
                                href={row.editUrl}
                                className="flex items-center gap-s3 hover:underline"
                            >
                                {row.imageUrl ? (
                                    <img
                                        src={row.imageUrl}
                                        alt=""
                                        className="aspect-3/4 w-9 object-cover"
                                    />
                                ) : (
                                    <span className="aspect-3/4 w-9 bg-beige" />
                                )}
                                {row.name}
                            </Link>
                        ),
                    },
                    {
                        key: 'category',
                        label: 'Category',
                        render: (row) => row.category,
                    },
                    {
                        key: 'status',
                        label: 'Visibility',
                        render: (row) => (
                            <StatusText
                                value={row.status}
                                label={row.statusLabel}
                            />
                        ),
                    },
                    {
                        key: 'stock',
                        label: 'In stock',
                        numeric: true,
                        render: (row) => row.stock,
                    },
                    {
                        key: 'price',
                        label: 'Price',
                        numeric: true,
                        render: (row) => row.price,
                    },
                ]}
            />
            <Pagination
                links={products.links}
                total={products.total}
                label="products"
            />
        </>
    );
}
