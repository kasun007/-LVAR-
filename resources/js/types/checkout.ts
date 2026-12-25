export type ShippingOption = {
    method: string;
    label: string;
    price: number;
    priceFormatted: string;
    estimate: string;
};

export type CheckoutDistrict = {
    id: number;
    name: string;
    cities: { id: number; name: string }[];
    shipping: ShippingOption[];
};

export type PaymentMethod = {
    code: string;
    label: string;
    note: string | null;
};

export type CheckoutFields = {
    checkout_key: string;
    name: string;
    email: string;
    phone: string;
    line_1: string;
    line_2: string;
    district_id: string;
    city_id: string;
    shipping_method: string;
    payment_method: string;
    expected_total: number | null;
};

export type OrderView = {
    number: string;
    status: string;
    statusLabel: string;
    placedAt: string;
    email: string;
    name: string;
    address: string[];
    shippingMethod: string;
    paymentMethod: string;
    paymentStatus: string | null;
    subtotalFormatted: string;
    shippingFormatted: string;
    totalFormatted: string;
    items: {
        id: number;
        name: string;
        colour: string;
        size: string;
        quantity: number;
        unitPriceFormatted: string;
        totalFormatted: string;
    }[];
    events: { status: string; at: string }[];
};
