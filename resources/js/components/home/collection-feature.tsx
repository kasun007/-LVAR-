import { CampaignLink } from '@/components/home/campaign-link';
import type { Collection } from '@/types';

/**
 * HOME-4: one collection as a full-width image with its name in display-lg
 * (DESIGN section 11, collections) and a link to the edit.
 */
export function CollectionFeature({ collection }: { collection: Collection }) {
    return (
        <section
            aria-labelledby="collection-feature"
            className="relative grid min-h-[560px] items-end overflow-hidden bg-charcoal text-on-dark md:aspect-2/1 md:min-h-0"
        >
            {collection.heroUrl && (
                <img
                    src={collection.heroUrl}
                    alt=""
                    loading="lazy"
                    decoding="async"
                    className="absolute inset-0 size-full object-cover"
                />
            )}
            <div
                aria-hidden="true"
                className="absolute inset-0 bg-linear-to-t from-black/80 via-black/45 via-50% to-black/10 md:bg-linear-to-r md:from-black/60 md:via-black/10"
            />
            <div className="relative mx-auto grid w-full max-w-container justify-items-start gap-s4 px-s4 py-s7 md:px-s6 md:py-s8">
                <p className="text-caps text-on-dark uppercase">
                    The collection
                </p>
                <h2
                    id="collection-feature"
                    className="font-serif text-display-lg"
                >
                    {collection.name}
                </h2>
                {collection.story && (
                    <p className="max-w-[40ch] text-body text-on-dark">
                        {collection.story}
                    </p>
                )}
                <CampaignLink href={collection.url} className="mt-s2 -ml-s2">
                    Discover the edit
                </CampaignLink>
            </div>
        </section>
    );
}
