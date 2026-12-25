import type { ProductCard } from '@/types';

/** A product as the server sends it, for component tests. */
export function makeProduct(overrides: Partial<ProductCard> = {}): ProductCard {
    const image = {
        id: 1,
        colourId: 10,
        view: 'front' as const,
        url: '/storage/products/a/original.jpg',
        srcset: '',
        width: 1200,
        height: 1600,
        alt: 'Satin wrap dress',
    };

    return {
        id: 7,
        name: 'Satin wrap dress',
        slug: 'satin-wrap-dress',
        url: '/products/satin-wrap-dress',
        price: 13500,
        priceFormatted: 'LKR 13,500',
        label: null,
        soldOut: false,
        colours: [
            {
                id: 10,
                name: 'Cornflower',
                hex: '#4f74a6',
                image,
                hoverImage: null,
            },
            {
                id: 11,
                name: 'Black',
                hex: '#1f1d1c',
                image: { ...image, id: 2, colourId: 11 },
                hoverImage: null,
            },
        ],
        variants: [
            { id: 100, colourId: 10, size: 'S', inStock: true },
            { id: 101, colourId: 10, size: 'M', inStock: false },
            { id: 102, colourId: 10, size: 'L', inStock: true },
            { id: 200, colourId: 11, size: 'S', inStock: true },
            { id: 201, colourId: 11, size: 'M', inStock: true },
        ],
        ...overrides,
    };
}
