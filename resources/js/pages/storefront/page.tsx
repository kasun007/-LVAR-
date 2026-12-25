import { Head } from '@inertiajs/react';

import { Accordion } from '@/components/ui/accordion';

type ContentPage = {
    slug: string;
    title: string;
    intro: string | null;
    placeholder: boolean;
    sections: { title: string; items: { title: string; body: string }[] }[];
};

/**
 * PAGE-1, PAGE-7, PAGE-8. About reads as text; FAQ and Shipping and Returns
 * use an accordion in one narrow column (DESIGN section 10).
 */
export default function ContentPage({ page }: { page: ContentPage }) {
    const asAccordion = page.slug !== 'about';

    return (
        <>
            <Head title={page.title}>
                {page.intro && (
                    <meta
                        name="description"
                        head-key="description"
                        content={page.intro}
                    />
                )}
            </Head>
            <div className="mx-auto max-w-[760px] px-s4 pt-s6 pb-s8 md:pt-s7">
                <h1 className="font-serif text-display-lg">{page.title}</h1>
                {page.intro && (
                    <p className="mt-s4 text-lead text-ink-muted">
                        {page.intro}
                    </p>
                )}
                {page.placeholder && (
                    <p
                        role="note"
                        className="mt-s5 border-l-2 border-caution bg-ivory px-s4 py-s3 text-small text-caution"
                    >
                        Parts of this policy are placeholder text and will be
                        confirmed before the store opens.
                    </p>
                )}
                {page.sections.map((section) => (
                    <section key={section.title} className="mt-s7">
                        <h2 className="mb-s4 font-serif text-title-sm">
                            {section.title}
                        </h2>
                        {asAccordion ? (
                            <Accordion
                                items={section.items.map((item) => ({
                                    title: item.title,
                                    body: item.body,
                                }))}
                            />
                        ) : (
                            <div className="grid gap-s5">
                                {section.items.map((item) => (
                                    <div key={item.title}>
                                        <h3 className="text-ui">
                                            {item.title}
                                        </h3>
                                        <p className="mt-s2 text-body text-ink-muted">
                                            {item.body}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>
                ))}
            </div>
        </>
    );
}
