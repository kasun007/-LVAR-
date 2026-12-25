import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

/** The admin page title, its main action, and the last save's confirmation. */
export function PageHeader({
    title,
    actions,
}: {
    title: string;
    actions?: ReactNode;
}) {
    const { status } = usePage().props;

    return (
        <div className="mb-s6 grid gap-s4">
            <div className="flex flex-wrap items-center justify-between gap-s4">
                <h1 className="font-serif text-title">{title}</h1>
                {actions && (
                    <div className="flex flex-wrap gap-s3">{actions}</div>
                )}
            </div>
            {status && (
                <p
                    role="status"
                    className="border-l-2 border-success bg-ivory px-s4 py-s3 text-small"
                >
                    {status}
                </p>
            )}
        </div>
    );
}
