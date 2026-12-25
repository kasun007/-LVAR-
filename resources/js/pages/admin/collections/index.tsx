import { Head, Link } from '@inertiajs/react';

import { DataTable } from '@/components/admin/data-table';
import { PageHeader } from '@/components/admin/page-header';
import { StatusText } from '@/components/admin/status-text';
import { Button } from '@/components/ui/button';

type Row = {
    id: number;
    name: string;
    heroUrl: string | null;
    isVisible: boolean;
    products: number;
    editUrl: string;
    url: string;
};

/** Curated collections (PAGE-2). */
export default function Collections({ collections }: { collections: Row[] }) {
    return (
        <>
            <Head title="Collections" />
            <PageHeader
                title="Collections"
                actions={
                    <Button asChild size="sm">
                        <Link href="/admin/collections/create">
                            Add collection
                        </Link>
                    </Button>
                }
            />
            <DataTable
                caption="Collections"
                rows={collections}
                rowKey={(row) => row.id}
                empty="No collections yet."
                columns={[
                    {
                        key: 'name',
                        label: 'Collection',
                        render: (row) => (
                            <Link
                                href={row.editUrl}
                                className="flex items-center gap-s3 hover:underline"
                            >
                                {row.heroUrl ? (
                                    <img
                                        src={row.heroUrl}
                                        alt=""
                                        className="aspect-[2/1] w-20 object-cover"
                                    />
                                ) : (
                                    <span className="aspect-[2/1] w-20 bg-sand" />
                                )}
                                {row.name}
                            </Link>
                        ),
                    },
                    {
                        key: 'visible',
                        label: 'Visibility',
                        render: (row) => (
                            <StatusText
                                value={row.isVisible ? 'published' : 'archived'}
                                label={row.isVisible ? 'Visible' : 'Hidden'}
                            />
                        ),
                    },
                    {
                        key: 'products',
                        label: 'Products',
                        numeric: true,
                        render: (row) => row.products,
                    },
                    {
                        key: 'view',
                        label: 'Store',
                        render: (row) => (
                            <a
                                href={row.url}
                                target="_blank"
                                rel="noreferrer"
                                className="link-underline"
                            >
                                View
                            </a>
                        ),
                    },
                ]}
            />
        </>
    );
}
