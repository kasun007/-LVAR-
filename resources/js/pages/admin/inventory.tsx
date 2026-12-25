import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

import { DataTable } from '@/components/admin/data-table';
import { PageHeader } from '@/components/admin/page-header';
import { StatusText } from '@/components/admin/status-text';
import type { LowStockRow } from '@/types';

/** ADM-6: low and sold-out sizes, with stock editable in place. */
export default function Inventory({
    variants,
    threshold,
}: {
    variants: LowStockRow[];
    threshold: number;
}) {
    return (
        <>
            <Head title="Inventory" />
            <PageHeader title="Inventory" />
            <p className="mb-s5 text-small text-ink-muted">
                Sizes with {threshold} or fewer left, on products in the store.
                Stock falls by itself when orders are placed.
            </p>
            <DataTable
                caption="Low and sold-out stock"
                rows={variants}
                rowKey={(row) => row.id}
                empty="Nothing is running low."
                columns={[
                    {
                        key: 'product',
                        label: 'Product',
                        render: (row) => (
                            <Link
                                href={row.editUrl}
                                className="hover:underline"
                            >
                                {row.product}
                            </Link>
                        ),
                    },
                    {
                        key: 'variant',
                        label: 'Colour and size',
                        render: (row) => `${row.colour}, ${row.size}`,
                    },
                    {
                        key: 'sku',
                        label: 'SKU',
                        render: (row) => (
                            <span className="tabular-nums">{row.sku}</span>
                        ),
                    },
                    {
                        key: 'status',
                        label: 'Status',
                        render: (row) => <StatusText value={row.status} />,
                    },
                    {
                        key: 'stock',
                        label: 'Stock',
                        numeric: true,
                        render: (row) => <StockInput row={row} />,
                    },
                ]}
            />
        </>
    );
}

function StockInput({ row }: { row: LowStockRow }) {
    const [value, setValue] = useState(String(row.stock));

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                router.put(
                    `/admin/inventory/${row.id}`,
                    { stock: { [row.id]: Number(value) } },
                    { preserveScroll: true },
                );
            }}
            className="flex justify-end gap-s2"
        >
            <input
                aria-label={`Stock of ${row.product}, ${row.colour}, ${row.size}`}
                inputMode="numeric"
                value={value}
                onChange={(event) => setValue(event.target.value)}
                className="h-control-sm w-20 border border-edge bg-off-white text-center tabular-nums"
            />
            {value !== String(row.stock) && (
                <button type="submit" className="px-s2 link-underline">
                    Save
                </button>
            )}
        </form>
    );
}
