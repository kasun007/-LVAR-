import { Head } from '@inertiajs/react';
import { useEffect, useRef } from 'react';

import { Button } from '@/components/ui/button';

/**
 * Sends the shopper to PayHere's secure page with a form post (DESIGN
 * section 5). Card details are typed there, never here (CHK-6).
 */
export default function PaymentRedirect({
    url,
    fields,
    number,
}: {
    url: string;
    fields: Record<string, string>;
    number: string;
}) {
    const form = useRef<HTMLFormElement>(null);

    useEffect(() => {
        form.current?.submit();
    }, []);

    return (
        <>
            <Head title="Taking you to payment" />
            <div className="mx-auto grid max-w-[560px] justify-items-center gap-s5 px-s4 py-s8 text-center">
                <h1 className="font-serif text-title">
                    Taking you to secure payment
                </h1>
                <p className="text-body text-ink-muted">
                    Order {number} is saved. You will enter your card details on
                    our payment partner's page.
                </p>
                <form ref={form} method="post" action={url}>
                    {Object.entries(fields).map(([name, value]) => (
                        <input
                            key={name}
                            type="hidden"
                            name={name}
                            value={value}
                        />
                    ))}
                    <Button type="submit">Continue to payment</Button>
                </form>
            </div>
        </>
    );
}
