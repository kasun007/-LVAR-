import { Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';

import { ProductGallery } from '@/components/product/product-gallery';
import { ProductListing } from '@/components/product/product-listing';
import { ProductOptions } from '@/components/product/product-options';
import { SizeGuide } from '@/components/product/size-guide';
import { Accordion } from '@/components/ui/accordion';
import { useShop } from '@/hooks/use-shop';
import type { ProductCard, ProductDetail } from '@/types';

type ProductShowProps = {
    product: ProductDetail;
    related: ProductCard[];
    deliveryEstimate: string | null;
};

/** PDP-1 to PDP-8 (pictures 04 and 05). */
export default function ProductShow({
    product,
    related,
    deliveryEstimate,
}: ProductShowProps) {
    const shop = useShop();
    const [colourId, setColourId] = useState(product.colours[0]?.id ?? 0);
    const [guideOpen, setGuideOpen] = useState(false);

    // Changing colour changes the pictures (PDP-3).
    const images = useMemo(
        () =>
            product.images.filter(
                (image) =>
                    image.colourId === colourId || image.colourId === null,
            ),
        [product.images, colourId],
    );

    const colour = product.colours.find((item) => item.id === colourId);
    const firstImage = images[0];

    return (
        <>
            <Head title={product.name}>
                <meta
                    name="description"
                    head-key="description"
                    content={product.description}
                />
                {firstImage && (
                    <meta
                        property="og:image"
                        head-key="og:image"
                        content={firstImage.url}
                    />
                )}
                <script type="application/ld+json" head-key="structured-data">
                    {JSON.stringify({
                        '@context': 'https://schema.org',
                        '@type': 'Product',
                        name: product.name,
                        description: product.description,
                        image: product.images.map((image) => image.url),
                        offers: {
                            '@type': 'Offer',
                            price: product.price,
                            priceCurrency: 'LKR',
                            availability: product.soldOut
                                ? 'https://schema.org/OutOfStock'
                                : 'https://schema.org/InStock',
                        },
                    })}
                </script>
            </Head>

            <div className="mx-auto max-w-container px-s4 pt-s4 pb-28 md:px-s6 md:pt-s5 md:pb-s8">
                <div className="grid items-start gap-s5 lg:grid-cols-[minmax(0,1fr)_420px] lg:gap-s7">
                    <ProductGallery
                        key={colourId}
                        images={images}
                        name={product.name}
                    />

                    <div className="grid gap-s5 lg:sticky lg:top-24 lg:pt-s5">
                        <div>
                            <h1 className="font-serif text-title">
                                {product.name}
                            </h1>
                            <p className="text-lead tabular-nums">
                                {product.priceFormatted}
                            </p>
                            {product.label && !product.soldOut && (
                                <p className="mt-s2 text-caps text-ink-muted uppercase">
                                    {product.label}
                                </p>
                            )}
                        </div>
                        <p className="text-body">{product.description}</p>

                        <ProductOptions
                            product={product}
                            colourId={colourId}
                            onColour={setColourId}
                            onAdd={shop.add}
                            onWish={shop.toggleWish}
                            wished={shop.isWished(product)}
                            adding={shop.adding}
                            withQuantity
                            stickyOnPhone
                            onGuide={
                                product.category.slug === 'accessories'
                                    ? undefined
                                    : () => setGuideOpen(true)
                            }
                            note={deliveryEstimate}
                        />

                        <Accordion
                            open={0}
                            items={[
                                {
                                    title: 'Product information',
                                    body:
                                        product.information ??
                                        `${product.name} in ${colour?.name ?? 'the colour shown'}.`,
                                },
                                {
                                    title: 'Fabric and material',
                                    body:
                                        product.fabric ??
                                        'Details coming soon.',
                                },
                                {
                                    title: 'Care instructions',
                                    body:
                                        product.care ??
                                        'Follow the care label inside the garment.',
                                },
                                {
                                    title: 'Shipping and returns',
                                    body: (
                                        <>
                                            Standard delivery across Sri Lanka
                                            in 2 to 4 working days, and next-day
                                            express in Colombo district. See{' '}
                                            <a
                                                href="/shipping-returns"
                                                className="underline underline-offset-4"
                                            >
                                                shipping and returns
                                            </a>{' '}
                                            for the full policy.
                                        </>
                                    ),
                                },
                            ]}
                        />
                    </div>
                </div>

                {related.length > 0 && (
                    <section className="pt-s7 md:pt-s8">
                        <h2 className="mb-s6 font-serif text-title">
                            You may also like
                        </h2>
                        <ProductListing products={related} />
                    </section>
                )}
            </div>

            <SizeGuide open={guideOpen} onOpenChange={setGuideOpen} />
        </>
    );
}
