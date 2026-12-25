import { Head, useForm, usePage } from '@inertiajs/react';

import {
    CheckoutForm,
    checkoutTotal,
} from '@/components/checkout/checkout-form';
import { OrderSummary } from '@/components/checkout/order-summary';
import { formatLKR } from '@/lib/money';
import checkout from '@/routes/checkout';
import type { CheckoutDistrict, CheckoutFields, PaymentMethod } from '@/types';

type CheckoutProps = {
    checkoutKey: string;
    districts: CheckoutDistrict[];
    paymentMethods: PaymentMethod[];
    customer: { name: string; email: string; phone: string };
};

/** The single-page checkout (picture 07). */
export default function Checkout({
    checkoutKey,
    districts,
    paymentMethods,
    customer,
}: CheckoutProps) {
    const { bag } = usePage().props;

    const form = useForm<CheckoutFields>({
        checkout_key: checkoutKey,
        name: customer.name,
        email: customer.email,
        phone: customer.phone,
        line_1: '',
        line_2: '',
        district_id: '',
        city_id: '',
        shipping_method: 'standard',
        payment_method: paymentMethods[0]?.code ?? '',
        expected_total: null,
    });

    const district = districts.find(
        (item) => String(item.id) === form.data.district_id,
    );
    const shipping = district?.shipping.find(
        (option) => option.method === form.data.shipping_method,
    );
    const total = checkoutTotal(bag.subtotal, districts, form.data);

    const submit = () => {
        // The server compares this with its own total and stops if they
        // differ; it never charges what the browser sends.
        form.transform((data) => ({ ...data, expected_total: total }));
        form.post(checkout.store.url(), { preserveScroll: true });
    };

    return (
        <>
            <Head title="Checkout" />
            <div className="mx-auto grid max-w-container md:grid-cols-[minmax(0,1fr)_minmax(320px,480px)]">
                <div className="md:order-2">
                    <OrderSummary
                        lines={bag.lines}
                        subtotal={bag.subtotalFormatted}
                        shipping={shipping?.priceFormatted ?? null}
                        shippingLabel={shipping?.label ?? 'Delivery'}
                        total={formatLKR(total)}
                    />
                </div>
                <div className="px-s4 pt-s6 pb-s7 md:px-s6 md:pt-s7 lg:px-20">
                    <h1 className="mb-s6 font-serif text-title">Checkout</h1>
                    <CheckoutForm
                        data={form.data}
                        setData={form.setData}
                        errors={form.errors}
                        districts={districts}
                        paymentMethods={paymentMethods}
                        subtotal={bag.subtotal}
                        processing={form.processing}
                        onSubmit={submit}
                    />
                </div>
            </div>
        </>
    );
}
