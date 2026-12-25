import { Head, Link } from '@inertiajs/react';

const WORDS: Record<number, [string, string]> = {
    403: ['This page is private', 'You do not have access to this page.'],
    404: [
        'We could not find that page',
        'It may have moved, or the address may have a mistake in it.',
    ],
    419: ['This page timed out', 'Go back, refresh the page and try again.'],
    429: ['Too many tries', 'Please wait a minute, then try again.'],
    500: ['Something went wrong on our side', 'Please try again in a moment.'],
    503: ['We will be back shortly', 'The store is being updated.'],
};

/** A plain page with a link home and, for server problems, a reference number (DESIGN section 8). */
export default function ErrorPage({
    status,
    reference,
}: {
    status: number;
    reference: string | null;
}) {
    const [title, text] = WORDS[status] ?? WORDS[500]!;

    return (
        <>
            <Head title={title} />
            <div className="mx-auto grid max-w-[640px] justify-items-start gap-s4 px-s4 py-s8">
                <p className="text-caps text-ink-muted uppercase">
                    Error {status}
                </p>
                <h1 className="font-serif text-title">{title}</h1>
                <p className="text-lead text-ink-muted">{text}</p>
                {reference && (
                    <p className="text-small text-ink-muted">
                        If you contact us about this, quote reference{' '}
                        <span className="text-charcoal tabular-nums">
                            {reference}
                        </span>
                        .
                    </p>
                )}
                <Link href="/" className="py-s3 text-ui link-underline">
                    Back to the store
                </Link>
            </div>
        </>
    );
}
