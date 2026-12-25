import { Head, router } from '@inertiajs/react';

import { PageHeader } from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';

type Message = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    message: string;
    read: boolean;
    at: string;
};

/** Messages from the contact form (PAGE-4). */
export default function Messages({ messages }: { messages: Message[] }) {
    return (
        <>
            <Head title="Messages" />
            <PageHeader title="Messages" />
            {messages.length === 0 ? (
                <p className="text-small text-ink-muted">No messages yet.</p>
            ) : (
                <ul className="grid max-w-[760px] gap-s4">
                    {messages.map((message) => (
                        <li
                            key={message.id}
                            className={
                                message.read
                                    ? 'border border-hairline p-s5'
                                    : 'border border-black p-s5'
                            }
                        >
                            <div className="mb-s3 flex flex-wrap items-baseline justify-between gap-s3 text-small">
                                <span className="text-ui">
                                    {message.name}{' '}
                                    {!message.read && (
                                        <span className="text-caps text-caution uppercase">
                                            New
                                        </span>
                                    )}
                                </span>
                                <span className="text-ink-muted">
                                    {message.at}
                                </span>
                            </div>
                            <p className="mb-s3 text-small text-ink-muted">
                                <a
                                    href={`mailto:${message.email}`}
                                    className="underline underline-offset-4"
                                >
                                    {message.email}
                                </a>
                                {message.phone && ` · ${message.phone}`}
                            </p>
                            <p className="text-body whitespace-pre-line">
                                {message.message}
                            </p>
                            {!message.read && (
                                <Button
                                    size="sm"
                                    variant="secondary"
                                    className="mt-s4"
                                    onClick={() =>
                                        router.put(
                                            `/admin/messages/${message.id}/read`,
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Mark as read
                                </Button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}
