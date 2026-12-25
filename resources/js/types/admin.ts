export type OrderRow = {
    number: string;
    url: string;
    date: string;
    customer: string;
    status: string;
    statusLabel: string;
    total: string;
    paymentMethod: string;
};

export type LowStockRow = {
    id: number;
    product: string;
    editUrl: string;
    colour: string;
    size: string;
    sku: string;
    stock: number;
    status: string;
    imageUrl: string | null;
};

export type Option = { value: string; label: string };

export type Paginated<T> = {
    data: T[];
    links: { previous: string | null; next: string | null };
    total: number;
};
