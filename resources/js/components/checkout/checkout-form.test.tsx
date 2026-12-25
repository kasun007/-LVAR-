import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { describe, expect, it, vi } from 'vite-plus/test';

import { CheckoutForm } from '@/components/checkout/checkout-form';
import type { CheckoutDistrict, CheckoutFields } from '@/types';

const districts: CheckoutDistrict[] = [
    {
        id: 1,
        name: 'Colombo',
        cities: [
            { id: 10, name: 'Colombo 03' },
            { id: 11, name: 'Dehiwala' },
        ],
        shipping: [
            {
                method: 'standard',
                label: 'Standard delivery',
                price: 450,
                priceFormatted: 'LKR 450',
                estimate: '2 to 4 working days',
            },
            {
                method: 'express',
                label: 'Express delivery',
                price: 950,
                priceFormatted: 'LKR 950',
                estimate: 'Next working day',
            },
        ],
    },
    {
        id: 2,
        name: 'Kandy',
        cities: [{ id: 20, name: 'Peradeniya' }],
        shipping: [
            {
                method: 'standard',
                label: 'Standard delivery',
                price: 450,
                priceFormatted: 'LKR 450',
                estimate: '2 to 4 working days',
            },
        ],
    },
];

const empty: CheckoutFields = {
    checkout_key: 'key',
    name: '',
    email: '',
    phone: '',
    line_1: '',
    line_2: '',
    district_id: '',
    city_id: '',
    shipping_method: 'standard',
    payment_method: 'cash_on_delivery',
    expected_total: null,
};

function Harness({
    errors = {},
    onSubmit = vi.fn(),
}: {
    errors?: Record<string, string>;
    onSubmit?: () => void;
}) {
    const [data, setDataState] = useState(empty);

    return (
        <CheckoutForm
            data={data}
            setData={(key, value) =>
                setDataState((current) => ({ ...current, [key]: value }))
            }
            errors={errors}
            districts={districts}
            paymentMethods={[
                {
                    code: 'card',
                    label: 'Credit or debit card',
                    note: 'You enter card details on our payment partner’s secure page.',
                },
                {
                    code: 'cash_on_delivery',
                    label: 'Cash on delivery',
                    note: null,
                },
            ]}
            subtotal={62300}
            processing={false}
            onSubmit={onSubmit}
        />
    );
}

describe('CheckoutForm', () => {
    it('CHK-1 shows each server error beside its own field', () => {
        render(
            <Harness
                errors={{
                    phone: 'Enter a Sri Lankan phone number, such as 077 123 4567.',
                    email: 'Enter an email address like name@example.com.',
                }}
            />,
        );

        expect(
            screen.getByLabelText('Phone number'),
        ).toHaveAccessibleDescription(
            'Enter a Sri Lankan phone number, such as 077 123 4567.',
        );
        expect(screen.getByLabelText('Phone number')).toHaveAttribute(
            'aria-invalid',
            'true',
        );
        expect(screen.getByLabelText('Email')).toHaveAccessibleDescription(
            'Enter an email address like name@example.com.',
        );
        expect(screen.getByLabelText('Full name')).not.toHaveAttribute(
            'aria-invalid',
        );
    });

    it('CHK-2 lists the cities of the chosen district, and only then', async () => {
        const user = userEvent.setup();
        render(<Harness />);

        const city = screen.getByLabelText('City');
        expect(city).toBeDisabled();

        await user.selectOptions(screen.getByLabelText('District'), 'Colombo');

        expect(city).toBeEnabled();
        expect(
            within(city)
                .getAllByRole('option')
                .map((option) => option.textContent),
        ).toEqual(['Choose a city', 'Colombo 03', 'Dehiwala']);
    });

    it('CHK-2 clears the city when the district changes', async () => {
        const user = userEvent.setup();
        render(<Harness />);

        await user.selectOptions(screen.getByLabelText('District'), 'Colombo');
        await user.selectOptions(screen.getByLabelText('City'), 'Dehiwala');
        await user.selectOptions(screen.getByLabelText('District'), 'Kandy');

        expect(screen.getByLabelText('City')).toHaveValue('');
        expect(
            within(screen.getByLabelText('City')).getByRole('option', {
                name: 'Peradeniya',
            }),
        ).toBeInTheDocument();
    });

    it('CHK-3 shows each method’s price and updates the total', async () => {
        const user = userEvent.setup();
        render(<Harness />);
        await user.selectOptions(screen.getByLabelText('District'), 'Colombo');

        expect(
            screen.getByRole('button', { name: 'Place order, LKR 62,750' }),
        ).toBeInTheDocument();

        await user.click(
            screen.getByRole('radio', { name: /Express delivery/ }),
        );

        expect(
            screen.getByRole('button', { name: 'Place order, LKR 63,250' }),
        ).toBeInTheDocument();
        expect(screen.getByText('LKR 950')).toBeInTheDocument();
    });

    it('CHK-3 offers only the methods that reach the district', async () => {
        const user = userEvent.setup();
        render(<Harness />);
        await user.selectOptions(screen.getByLabelText('District'), 'Colombo');
        await user.click(
            screen.getByRole('radio', { name: /Express delivery/ }),
        );

        await user.selectOptions(screen.getByLabelText('District'), 'Kandy');

        expect(
            screen.queryByRole('radio', { name: /Express delivery/ }),
        ).not.toBeInTheDocument();
        expect(
            screen.getByRole('radio', { name: /Standard delivery/ }),
        ).toBeChecked();
    });

    it('CHK-4 offers card and cash on delivery', () => {
        render(<Harness />);

        const payment = screen.getByRole('group', { name: 'Payment method' });
        expect(within(payment).getAllByRole('radio')).toHaveLength(2);
        expect(
            within(payment).getByRole('radio', { name: /Cash on delivery/ }),
        ).toBeChecked();
    });

    it('shows a sold-out or changed-total problem at the top', () => {
        render(
            <Harness
                errors={{ total: 'The total has changed to LKR 64,000.' }}
            />,
        );

        expect(screen.getByRole('alert')).toHaveTextContent(
            'The total has changed to LKR 64,000.',
        );
    });

    it('submits through the page', async () => {
        const user = userEvent.setup();
        const onSubmit = vi.fn();
        render(<Harness onSubmit={onSubmit} />);

        await user.click(screen.getByRole('button', { name: /Place order/ }));

        expect(onSubmit).toHaveBeenCalledOnce();
    });
});
