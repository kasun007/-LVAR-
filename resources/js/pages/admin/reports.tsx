import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

import { BarChart } from '@/components/admin/bar-chart';
import { DataTable } from '@/components/admin/data-table';
import { PageHeader } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';

type Row = {
    name: string;
    quantity: number;
    revenue: number;
    revenueFormatted: string;
};
type Day = {
    date: string;
    orders: number;
    revenue: number;
    revenueFormatted: string;
};

const shortDate = (iso: string) =>
    new Date(`${iso}T00:00:00`).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
    });
const compactLKR = (value: number) =>
    value >= 1000
        ? `${Math.round(value / 1000).toLocaleString('en-US')}k`
        : String(value);

/** ADM-9: sales by day, product and category for a chosen period. */
export default function Reports({
    filters,
    totals,
    days,
    products,
    categories,
}: {
    filters: { from: string; to: string };
    totals: { orders: number; revenue: string; average: string };
    days: Day[];
    products: Row[];
    categories: Row[];
}) {
    const [period, setPeriod] = useState(filters);

    const columns = [
        { key: 'name', label: 'Name', render: (row: Row) => row.name },
        {
            key: 'quantity',
            label: 'Pieces sold',
            numeric: true,
            render: (row: Row) => row.quantity,
        },
        {
            key: 'revenue',
            label: 'Sales',
            numeric: true,
            render: (row: Row) => row.revenueFormatted,
        },
    ];

    return (
        <>
            <Head title="Reports" />
            <PageHeader title="Reports" />
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    router.get('/admin/reports', period, {
                        preserveState: true,
                    });
                }}
                className="mb-s6 grid max-w-[640px] items-end gap-s4 md:grid-cols-[1fr_1fr_auto]"
            >
                <Field
                    label="From"
                    type="date"
                    value={period.from}
                    onChange={(event) =>
                        setPeriod({ ...period, from: event.target.value })
                    }
                />
                <Field
                    label="To"
                    type="date"
                    value={period.to}
                    onChange={(event) =>
                        setPeriod({ ...period, to: event.target.value })
                    }
                />
                <Button type="submit" variant="secondary">
                    Show
                </Button>
            </form>

            <dl className="mb-s7 grid grid-cols-3 border-y border-hairline">
                {[
                    ['Sales', totals.revenue],
                    ['Orders', String(totals.orders)],
                    ['Average order', totals.average],
                ].map(([label, value], index) => (
                    <div
                        key={label}
                        className={
                            index === 0
                                ? 'py-s5 pr-s5'
                                : 'border-l border-hairline py-s5 pl-s5'
                        }
                    >
                        <dt className="text-small text-ink-muted">{label}</dt>
                        <dd className="font-serif text-title-sm tabular-nums">
                            {value}
                        </dd>
                    </div>
                ))}
            </dl>

            <section className="mb-s7">
                <BarChart
                    title="Sales by day (LKR)"
                    axisLabel="Day, Sri Lankan time. Unpaid and cancelled orders are not counted."
                    formatTick={compactLKR}
                    bars={days.map((day) => ({
                        label: shortDate(day.date),
                        value: day.revenue,
                        display: `${day.revenueFormatted}, ${day.orders} ${day.orders === 1 ? 'order' : 'orders'}`,
                    }))}
                />
                <details className="mt-s4 text-small">
                    <summary className="min-h-11 cursor-pointer py-s3 underline underline-offset-4">
                        Show sales by day as a table
                    </summary>
                    <DataTable
                        caption="Sales by day"
                        rows={days}
                        rowKey={(row) => row.date}
                        columns={[
                            {
                                key: 'date',
                                label: 'Day',
                                render: (row) => shortDate(row.date),
                            },
                            {
                                key: 'orders',
                                label: 'Orders',
                                numeric: true,
                                render: (row) => row.orders,
                            },
                            {
                                key: 'revenue',
                                label: 'Sales',
                                numeric: true,
                                render: (row) => row.revenueFormatted,
                            },
                        ]}
                    />
                </details>
            </section>

            <div className="grid gap-s7 lg:grid-cols-2">
                <section>
                    <h2 className="mb-s4 font-serif text-title-sm">
                        By product
                    </h2>
                    <DataTable
                        caption="Sales by product"
                        rows={products}
                        rowKey={(row) => row.name}
                        columns={columns}
                        empty="No sales in this period."
                    />
                </section>
                <section>
                    <h2 className="mb-s4 font-serif text-title-sm">
                        By category
                    </h2>
                    <DataTable
                        caption="Sales by category"
                        rows={categories}
                        rowKey={(row) => row.name}
                        columns={columns}
                        empty="No sales in this period."
                    />
                </section>
            </div>
        </>
    );
}
