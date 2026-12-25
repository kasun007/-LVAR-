import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export type Column<Row> = {
    key: string;
    label: string;
    numeric?: boolean;
    render: (row: Row) => ReactNode;
};

/** A plain admin table (pictures 08 and 09): ivory headings, hairline rows. */
export function DataTable<Row>({
    caption,
    columns,
    rows,
    rowKey,
    empty = 'Nothing to show.',
}: {
    caption: string;
    columns: Column<Row>[];
    rows: Row[];
    rowKey: (row: Row) => string | number;
    empty?: string;
}) {
    if (rows.length === 0) {
        return (
            <p className="border-y border-hairline py-s6 text-center text-small text-ink-muted">
                {empty}
            </p>
        );
    }

    return (
        <div className="overflow-x-auto">
            <table className="w-full border-collapse text-small">
                <caption className="sr-only">{caption}</caption>
                <thead>
                    <tr>
                        {columns.map((column) => (
                            <th
                                key={column.key}
                                scope="col"
                                className={cn(
                                    'bg-ivory px-s4 py-s3 text-left text-micro font-normal whitespace-nowrap text-ink-muted',
                                    column.numeric && 'text-right',
                                )}
                            >
                                {column.label}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr key={rowKey(row)} className="hover:bg-ivory">
                            {columns.map((column) => (
                                <td
                                    key={column.key}
                                    className={cn(
                                        'border-b border-hairline px-s4 py-3.5 align-middle',
                                        column.numeric &&
                                            'text-right whitespace-nowrap tabular-nums',
                                    )}
                                >
                                    {column.render(row)}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
