import { Head, useForm, usePage } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';

type Business = {
    address: string;
    phone: string;
    email: string;
    hours: string;
    placeholder: boolean;
};

/** PAGE-4: a contact form and the business's details. */
export default function Contact({ business }: { business: Business }) {
    const { status } = usePage().props;
    const form = useForm({ name: '', email: '', phone: '', message: '' });

    return (
        <>
            <Head title="Contact us">
                <meta
                    name="description"
                    head-key="description"
                    content="Write to us, call us or visit the studio."
                />
            </Head>
            <div className="mx-auto max-w-container px-s4 pt-s6 pb-s8 md:px-s6 md:pt-s7">
                <h1 className="mb-s6 font-serif text-display-lg">Contact us</h1>
                <div className="grid items-start gap-s7 lg:grid-cols-[minmax(0,1fr)_360px]">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.post('/contact', {
                                preserveScroll: true,
                                onSuccess: () => form.reset(),
                            });
                        }}
                        noValidate
                        className="grid max-w-[640px] gap-s5"
                    >
                        {status && (
                            <p
                                role="status"
                                className="border-l-2 border-success bg-ivory px-s4 py-s3 text-small"
                            >
                                {status}
                            </p>
                        )}
                        <Field
                            label="Your name"
                            autoComplete="name"
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                            error={form.errors.name}
                        />
                        <div className="grid gap-s5 md:grid-cols-2 md:gap-s4">
                            <Field
                                label="Email"
                                type="email"
                                autoComplete="email"
                                value={form.data.email}
                                onChange={(event) =>
                                    form.setData('email', event.target.value)
                                }
                                error={form.errors.email}
                            />
                            <Field
                                label="Phone number"
                                optional
                                type="tel"
                                autoComplete="tel"
                                value={form.data.phone}
                                onChange={(event) =>
                                    form.setData('phone', event.target.value)
                                }
                                error={form.errors.phone}
                            />
                        </div>
                        <label className="grid gap-s2 text-small">
                            Message
                            <textarea
                                rows={6}
                                value={form.data.message}
                                onChange={(event) =>
                                    form.setData('message', event.target.value)
                                }
                                aria-invalid={
                                    form.errors.message ? true : undefined
                                }
                                className="border border-edge bg-off-white p-s4 text-body hover:border-black aria-invalid:border-danger"
                            />
                            {form.errors.message && (
                                <span className="text-danger">
                                    {form.errors.message}
                                </span>
                            )}
                        </label>
                        <Button
                            type="submit"
                            className="justify-self-start"
                            disabled={form.processing}
                        >
                            {form.processing ? 'Sending…' : 'Send message'}
                        </Button>
                        <p className="text-small text-ink-muted">
                            We use your details only to reply to this message.
                        </p>
                    </form>
                    <aside className="grid gap-s4 bg-ivory p-s5 text-body">
                        <h2 className="font-serif text-title-sm">
                            Visit or call
                        </h2>
                        <address className="not-italic">
                            {business.address}
                        </address>
                        <p>
                            <a
                                href={`tel:${business.phone.replace(/\s/g, '')}`}
                                className="underline underline-offset-4"
                            >
                                {business.phone}
                            </a>
                            <br />
                            <a
                                href={`mailto:${business.email}`}
                                className="underline underline-offset-4"
                            >
                                {business.email}
                            </a>
                        </p>
                        <p className="text-small text-ink-muted">
                            {business.hours}
                        </p>
                        {business.placeholder && (
                            <p className="text-small text-caution">
                                Placeholder details, to be confirmed before
                                launch.
                            </p>
                        )}
                    </aside>
                </div>
            </div>
        </>
    );
}
