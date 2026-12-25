/** Props every page receives from HandleInertiaRequests::share(). */
export type Announcement = {
    text: string;
    href: string | null;
};

export type StoreProps = {
    name: string;
};

export type BagLine = {
    id: number;
    variantId: number;
    name: string;
    url: string;
    colour: string;
    size: string;
    unitPrice: number;
    unitPriceFormatted: string;
    quantity: number;
    maxQuantity: number;
    totalFormatted: string;
    available: boolean;
    image: import('./catalogue').Image | null;
};

/** The bag as shared with every page; every figure comes from the server. */
export type Bag = {
    count: number;
    lines: BagLine[];
    subtotal: number;
    subtotalFormatted: string;
    shippingFormatted: string | null;
    total: number;
    totalFormatted: string;
};

export type AddedToBag = {
    name: string;
    colour: string;
    size: string;
    imageUrl: string | null;
};
