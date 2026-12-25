import { CircleAlert } from 'lucide-react';
import type { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { ChoiceList, Field, SelectField } from '@/components/ui/field';
import { formatLKR } from '@/lib/money';
import type { CheckoutDistrict, CheckoutFields, PaymentMethod } from '@/types';

type CheckoutFormProps = {
    data: CheckoutFields;
    setData: <K extends keyof CheckoutFields>(
        key: K,
        value: CheckoutFields[K],
    ) => void;
    errors: Partial<Record<keyof CheckoutFields | 'total' | 'bag', string>>;
    districts: CheckoutDistrict[];
    paymentMethods: PaymentMethod[];
    /** From the server; only shown here, never trusted from here. */
    subtotal: number;
    processing: boolean;
    onSubmit: () => void;
};

/**
 * CHK-1 to CHK-4: details, delivery address with district and city,
 * delivery method and payment. Mistakes appear beside each field. The city
 * list follows the district, and the total follows the delivery method.
 */
export function CheckoutForm({
    data,
    setData,
    errors,
    districts,
    paymentMethods,
    subtotal,
    processing,
    onSubmit,
}: CheckoutFormProps) {
    const district = districts.find(
        (item) => String(item.id) === data.district_id,
    );
    const shipping = district?.shipping ?? [];
    const chosen = shipping.find(
        (option) => option.method === data.shipping_method,
    );
    const total = subtotal + (chosen?.price ?? 0);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        onSubmit();
    };

    return (
        <form onSubmit={submit} noValidate className="grid gap-s7">
            {(errors.bag || errors.total) && (
                <div
                    role="alert"
                    className="flex gap-s3 border border-danger p-s4 text-small text-danger"
                >
                    <CircleAlert
                        aria-hidden="true"
                        className="mt-0.5 size-4 shrink-0"
                    />
                    <p>{errors.bag ?? errors.total}</p>
                </div>
            )}

            <section className="grid gap-s5">
                <h2 className="font-serif text-title-sm">Your details</h2>
                <Field
                    label="Full name"
                    name="name"
                    autoComplete="name"
                    value={data.name}
                    onChange={(event) => setData('name', event.target.value)}
                    error={errors.name}
                />
                <div className="grid gap-s5 md:grid-cols-2 md:gap-s4">
                    <Field
                        label="Email"
                        name="email"
                        type="email"
                        autoComplete="email"
                        value={data.email}
                        onChange={(event) =>
                            setData('email', event.target.value)
                        }
                        error={errors.email}
                    />
                    <Field
                        label="Phone number"
                        name="phone"
                        type="tel"
                        autoComplete="tel"
                        inputMode="tel"
                        placeholder="077 123 4567"
                        value={data.phone}
                        onChange={(event) =>
                            setData('phone', event.target.value)
                        }
                        error={errors.phone}
                    />
                </div>
            </section>

            <section className="grid gap-s5">
                <h2 className="font-serif text-title-sm">Delivery address</h2>
                <Field
                    label="Address"
                    name="line_1"
                    autoComplete="address-line1"
                    value={data.line_1}
                    onChange={(event) => setData('line_1', event.target.value)}
                    error={errors.line_1}
                />
                <Field
                    label="Apartment, floor or landmark"
                    optional
                    name="line_2"
                    autoComplete="address-line2"
                    value={data.line_2}
                    onChange={(event) => setData('line_2', event.target.value)}
                    error={errors.line_2}
                />
                <div className="grid gap-s5 md:grid-cols-2 md:gap-s4">
                    <SelectField
                        label="District"
                        name="district_id"
                        placeholder="Choose a district"
                        value={data.district_id}
                        options={districts.map((item) => ({
                            value: item.id,
                            label: item.name,
                        }))}
                        onChange={(event) => {
                            const next = districts.find(
                                (item) =>
                                    String(item.id) === event.target.value,
                            );
                            setData('district_id', event.target.value);
                            // The city list follows the district (CHK-2).
                            setData('city_id', '');
                            // Express may not reach the new district.
                            if (
                                !next?.shipping.some(
                                    (option) =>
                                        option.method === data.shipping_method,
                                )
                            ) {
                                setData(
                                    'shipping_method',
                                    next?.shipping[0]?.method ?? '',
                                );
                            }
                        }}
                        error={errors.district_id}
                    />
                    <SelectField
                        label="City"
                        name="city_id"
                        placeholder={
                            district
                                ? 'Choose a city'
                                : 'Choose a district first'
                        }
                        disabled={!district}
                        value={data.city_id}
                        options={(district?.cities ?? []).map((city) => ({
                            value: city.id,
                            label: city.name,
                        }))}
                        onChange={(event) =>
                            setData('city_id', event.target.value)
                        }
                        error={errors.city_id}
                    />
                </div>
                {district && shipping.length === 0 ? (
                    <p className="text-small text-danger">
                        We can't deliver to {district.name} yet.
                    </p>
                ) : (
                    <ChoiceList
                        legend="Delivery method"
                        name="shipping_method"
                        value={data.shipping_method}
                        onChange={(value) => setData('shipping_method', value)}
                        error={errors.shipping_method}
                        options={(shipping.length > 0
                            ? shipping
                            : [
                                  {
                                      method: 'standard',
                                      label: 'Standard delivery',
                                      priceFormatted: '',
                                      estimate:
                                          'Choose a district to see the price',
                                      price: 0,
                                  },
                              ]
                        ).map((option) => ({
                            value: option.method,
                            label: option.label,
                            note: option.estimate,
                            price: option.priceFormatted,
                        }))}
                    />
                )}
            </section>

            <section className="grid gap-s5">
                <h2 className="font-serif text-title-sm">Payment</h2>
                <ChoiceList
                    legend="Payment method"
                    name="payment_method"
                    value={data.payment_method}
                    onChange={(value) => setData('payment_method', value)}
                    error={errors.payment_method}
                    options={paymentMethods.map((method) => ({
                        value: method.code,
                        label: method.label,
                        note: method.note,
                    }))}
                />
                <Button type="submit" full disabled={processing}>
                    {processing
                        ? 'Placing your order…'
                        : `Place order, ${formatLKR(total)}`}
                </Button>
                <p className="text-small text-ink-muted">
                    By placing your order you agree to our{' '}
                    <a
                        href="/shipping-returns"
                        className="underline underline-offset-4"
                    >
                        shipping and returns policy
                    </a>
                    .
                </p>
            </section>
        </form>
    );
}

export function checkoutTotal(
    subtotal: number,
    districts: CheckoutDistrict[],
    data: CheckoutFields,
): number {
    const district = districts.find(
        (item) => String(item.id) === data.district_id,
    );
    const chosen = district?.shipping.find(
        (option) => option.method === data.shipping_method,
    );

    return subtotal + (chosen?.price ?? 0);
}
