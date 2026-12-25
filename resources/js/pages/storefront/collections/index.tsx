import { Head, Link } from '@inertiajs/react';

import type { Collection } from '@/types';

/** PAGE-2: curated collections as full-width pictures, names in display type. */
export default function CollectionIndex({
    collections,
}: {
    collections: Collection[];
}) {
    return (
        <>
            <Head title="Collections">
                <meta
                    name="description"
                    head-key="description"
                    content="Curated collections of pieces chosen to be worn together."
                />
            </Head>
            <div className="mx-auto max-w-container px-s4 pt-s6 pb-s7 md:px-s6 md:pt-s7 md:pb-s8">
                <h1 className="mb-s6 font-serif text-display-lg">
                    Collections
                </h1>
                <div className="grid gap-s6 md:gap-s7">
                    {collections.map((collection) => (
                        <Link
                            key={collection.id}
                            href={collection.url}
                            className="group grid gap-s4"
                        >
                            <span className="relative block aspect-[2/1] overflow-hidden bg-sand">
                                {collection.heroUrl && (
                                    <img
                                        src={collection.heroUrl}
                                        alt=""
                                        loading="lazy"
                                        className="size-full object-cover transition-transform duration-500 can-hover:group-hover:scale-[1.02]"
                                    />
                                )}
                            </span>
                            <span className="grid gap-s2 md:grid-cols-[1fr_auto] md:items-baseline">
                                <span className="font-serif text-display-lg">
                                    {collection.name}
                                </span>
                                <span className="text-ui link-underline">
                                    Explore
                                </span>
                            </span>
                            {collection.story && (
                                <span className="max-w-[60ch] text-body text-ink-muted">
                                    {collection.story}
                                </span>
                            )}
                        </Link>
                    ))}
                </div>
            </div>
        </>
    );
}
