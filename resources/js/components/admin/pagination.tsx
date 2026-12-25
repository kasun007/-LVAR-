import { Link } from '@inertiajs/react';

export function Pagination({
    links,
    total,
    label,
}: {
    links: { previous: string | null; next: string | null };
    total: number;
    label: string;
}) {
    return (
        <nav
            aria-label="Pages"
            className="mt-s5 flex items-center justify-between text-small"
        >
            <p className="text-ink-muted">
                {total} {label}
            </p>
            <div className="flex gap-s5">
                {links.previous ? (
                    <Link
                        href={links.previous}
                        preserveScroll
                        className="py-s3 link-underline"
                    >
                        Previous
                    </Link>
                ) : (
                    <span className="py-s3 text-ink-muted">Previous</span>
                )}
                {links.next ? (
                    <Link
                        href={links.next}
                        preserveScroll
                        className="py-s3 link-underline"
                    >
                        Next
                    </Link>
                ) : (
                    <span className="py-s3 text-ink-muted">Next</span>
                )}
            </div>
        </nav>
    );
}
