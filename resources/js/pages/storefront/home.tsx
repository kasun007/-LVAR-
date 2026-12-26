import { Head, Link } from '@inertiajs/react';

import { CampaignHero } from '@/components/home/campaign-hero';
import { CollectionFeature } from '@/components/home/collection-feature';
import { SectionHeading } from '@/components/home/section-heading';
import { ProductImage } from '@/components/product/product-image';
import { ProductListing } from '@/components/product/product-listing';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import collections from '@/routes/collections';
import pages from '@/routes/pages';
import products from '@/routes/products';
import type { Collection, Image, ProductCard } from '@/types';

type HomeProps = {
    hero: { url: string; alt: string } | null;
    story: { url: string; alt: string } | null;
    newArrivals: ProductCard[];
    categories: { name: string; url: string; image: Image | null }[];
    feature: Collection | null;
};

const INTRO =
    'Thoughtfully designed clothing for everyday elegance, made for Sri Lanka.';

/** HOME-1 to HOME-4 (picture 01 and 02). */
export default function Home({
    hero,
    story,
    newArrivals,
    categories,
    feature,
}: HomeProps) {
    const [first, second] = categories;

    return (
        <>
            <Head title="The art of everyday elegance">
                <meta
                    name="description"
                    head-key="description"
                    content={INTRO}
                />
            </Head>

            <CampaignHero
                image={hero}
                eyebrow="The new collection"
                title="The art of everyday elegance"
                subtitle="Discover thoughtfully designed pieces that celebrate individuality and timeless style."
                links={[
                    {
                        label: 'Explore collection',
                        href: collections.index.url(),
                    },
                    {
                        label: 'Shop new arrivals',
                        href: products.newArrivals.url(),
                    },
                ]}
            />

            <section
                aria-label="Introduction"
                className="mx-auto grid max-w-container justify-items-center gap-s5 px-s4 py-s7 text-center md:px-s6 md:py-s8"
            >
                <p className="max-w-[26ch] font-serif text-title">{INTRO}</p>
                <Link
                    href={pages.about.url()}
                    className="py-s3 text-caps uppercase link-underline"
                >
                    Our story
                </Link>
            </section>

            {newArrivals.length > 0 && (
                <section
                    aria-labelledby="new-arrivals"
                    className="mx-auto max-w-container px-s4 md:px-s6"
                >
                    <div className="mb-s6 flex items-end justify-between gap-s4 border-t border-hairline pt-s6 md:pt-s7">
                        <SectionHeading eyebrow="Just in" id="new-arrivals">
                            New arrivals
                        </SectionHeading>
                        <Link
                            href={products.newArrivals.url()}
                            className="shrink-0 py-s3 text-ui link-underline"
                        >
                            View all
                        </Link>
                    </div>
                    <ProductListing products={newArrivals} />
                </section>
            )}

            {feature && (
                <div className="mt-s7 md:mt-s8">
                    <CollectionFeature collection={feature} />
                </div>
            )}

            {first && second && (
                <section
                    aria-labelledby="shop-by-category"
                    className="mx-auto max-w-container px-s4 py-s7 md:px-s6 md:py-s8"
                >
                    <SectionHeading
                        eyebrow="Shop by category"
                        id="shop-by-category"
                        className="sr-only"
                    >
                        {first.name} and {second.name.toLowerCase()}
                    </SectionHeading>
                    <div className="grid items-end gap-s6 md:grid-cols-[7fr_5fr] md:gap-s5">
                        {[first, second].map((category, index) => (
                            <figure key={category.name} className="group">
                                <Link
                                    href={category.url}
                                    className="block overflow-hidden bg-sand"
                                    tabIndex={-1}
                                    aria-hidden="true"
                                >
                                    {category.image && (
                                        <ProductImage
                                            image={category.image}
                                            sizes={
                                                index === 0
                                                    ? '(min-width: 701px) 58vw, 100vw'
                                                    : '(min-width: 701px) 42vw, 100vw'
                                            }
                                            alt=""
                                            className={cn(
                                                index === 0
                                                    ? 'aspect-6/7'
                                                    : 'aspect-4/5',
                                                'w-full transition-transform duration-500 ease-out can-hover:group-hover:scale-[1.03]',
                                            )}
                                        />
                                    )}
                                </Link>
                                <figcaption className="flex items-end justify-between gap-s4 pt-s5">
                                    <span className="grid gap-s2">
                                        <span className="text-caps text-ink-muted uppercase">
                                            {String(index + 1).padStart(2, '0')}
                                        </span>
                                        <span className="font-serif text-title">
                                            {category.name}
                                        </span>
                                    </span>
                                    <Link
                                        href={category.url}
                                        className="py-s3 text-ui link-underline"
                                    >
                                        Shop {category.name.toLowerCase()}
                                    </Link>
                                </figcaption>
                            </figure>
                        ))}
                    </div>
                </section>
            )}

            <section
                aria-labelledby="our-approach"
                className="grid bg-beige md:grid-cols-2"
            >
                {story ? (
                    <img
                        src={story.url}
                        alt={story.alt}
                        loading="lazy"
                        className="aspect-square size-full object-cover"
                    />
                ) : (
                    <span className="aspect-square bg-sand" />
                )}
                <div className="grid content-center justify-items-start gap-s5 px-s4 py-s7 md:px-s7 md:py-s8 xl:px-s8">
                    <p className="text-caps text-ink-muted uppercase">
                        Our approach
                    </p>
                    <h2
                        id="our-approach"
                        className="font-serif text-display-lg"
                    >
                        Fewer pieces, better made
                    </h2>
                    <span
                        aria-hidden="true"
                        className="block h-px w-s7 bg-edge"
                    />
                    <p className="max-w-[44ch] text-lead">
                        Each collection starts with cloth. We choose the fabric
                        first, then draw the simplest shape that lets it move.
                    </p>
                    <Button asChild variant="secondary" className="mt-s2">
                        <Link href={pages.about.url()}>About us</Link>
                    </Button>
                </div>
            </section>
        </>
    );
}
