import { Head, Link } from '@inertiajs/react';

import { CampaignHero } from '@/components/home/campaign-hero';
import { ProductImage } from '@/components/product/product-image';
import { ProductListing } from '@/components/product/product-listing';
import { Button } from '@/components/ui/button';
import collections from '@/routes/collections';
import pages from '@/routes/pages';
import products from '@/routes/products';
import type { Image, ProductCard } from '@/types';

type HomeProps = {
    hero: { url: string; alt: string } | null;
    story: { url: string; alt: string } | null;
    newArrivals: ProductCard[];
    categories: { name: string; url: string; image: Image | null }[];
};

/** HOME-1 to HOME-4 (picture 01 and 02). */
export default function Home({
    hero,
    story,
    newArrivals,
    categories,
}: HomeProps) {
    const [first, second] = categories;

    return (
        <>
            <Head title="The art of everyday elegance">
                <meta
                    name="description"
                    head-key="description"
                    content="Thoughtfully designed clothing for everyday elegance, made for Sri Lanka."
                />
            </Head>

            <CampaignHero
                image={hero}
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

            {newArrivals.length > 0 && (
                <section className="mx-auto max-w-container px-s4 pt-s7 md:px-s6 md:pt-s8">
                    <div className="mb-s6 flex items-end justify-between">
                        <h2 className="font-serif text-title">New arrivals</h2>
                        <Link
                            href={products.newArrivals.url()}
                            className="py-s3 text-ui link-underline"
                        >
                            View all
                        </Link>
                    </div>
                    <ProductListing products={newArrivals} />
                </section>
            )}

            {first && second && (
                <section className="mx-auto max-w-container px-s4 pt-s7 md:px-s6 md:pt-s8">
                    <div className="grid items-end gap-s5 md:grid-cols-[7fr_5fr]">
                        {[first, second].map((category, index) => (
                            <figure key={category.name}>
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
                                            className={
                                                index === 0
                                                    ? 'aspect-6/7 w-full'
                                                    : 'aspect-4/5 w-full'
                                            }
                                        />
                                    )}
                                </Link>
                                <figcaption className="flex items-baseline justify-between pt-s4">
                                    <span className="font-serif text-title-sm">
                                        {category.name}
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

            <section className="mt-s7 grid bg-beige md:mt-s8 md:grid-cols-2">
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
                <div className="grid content-end justify-items-start gap-s5 px-s4 py-s6 md:py-s7 md:pr-s6 md:pl-s7">
                    <h2 className="font-serif text-display-lg">
                        Fewer pieces, better made
                    </h2>
                    <p className="max-w-[44ch] text-body">
                        Each collection starts with cloth. We choose the fabric
                        first, then draw the simplest shape that lets it move.
                    </p>
                    <Button asChild variant="secondary">
                        <Link href={pages.about.url()}>About us</Link>
                    </Button>
                </div>
            </section>
        </>
    );
}
