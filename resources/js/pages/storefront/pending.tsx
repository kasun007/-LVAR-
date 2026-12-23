import { Head } from '@inertiajs/react';

/*
 * Stands in for a storefront page until its build phase replaces it, so
 * every navigation link already leads somewhere (NAV-1). DESIGN phase 8
 * requires that no route renders this page at launch.
 */
export default function Pending({ title }: { title: string }) {
    return (
        <>
            <Head title={title} />
            <section className="mx-auto max-w-container px-s4 py-s7 md:px-[40px] md:py-s8">
                <h1 className="font-serif text-display-lg">{title}</h1>
                <p className="mt-s5 max-w-[48ch] text-lead text-ink-muted">
                    This page is being made. Please come back soon.
                </p>
            </section>
        </>
    );
}
