/** Shapes sent by the catalogue resources in app/Http/Resources. */

export type Image = {
    id: number;
    colourId: number | null;
    view: 'front' | 'back' | 'detail';
    url: string;
    srcset: string;
    width: number;
    height: number;
    alt: string;
};

export type ProductColour = {
    id: number;
    name: string;
    hex: string;
    image: Image | null;
    hoverImage: Image | null;
};

export type ProductVariant = {
    id: number;
    colourId: number;
    size: string;
    inStock: boolean;
};

export type ProductCard = {
    id: number;
    name: string;
    slug: string;
    url: string;
    price: number;
    priceFormatted: string;
    label: string | null;
    soldOut: boolean;
    colours: ProductColour[];
    variants: ProductVariant[];
};

export type ProductDetail = ProductCard & {
    description: string;
    information: string | null;
    fabric: string | null;
    care: string | null;
    category: { name: string; slug: string };
    images: Image[];
};

export type Category = { name: string; slug: string };

export type SortOption = { value: string; label: string };

export type ProductFilters = {
    category: string | null;
    sort: string;
    page: number;
    defaultSort: string;
};

export type Collection = {
    id: number;
    name: string;
    slug: string;
    story: string | null;
    url: string;
    heroUrl: string | null;
};

/** What a page passes to a card or quick view to add an item to the bag. */
export type AddToBag = (
    product: ProductCard,
    variant: ProductVariant,
    quantity?: number,
) => void;

export type ToggleWishlist = (product: ProductCard, wished: boolean) => void;
