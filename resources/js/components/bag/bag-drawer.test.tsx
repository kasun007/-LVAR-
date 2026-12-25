import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { BagDrawer } from '@/components/bag/bag-drawer';
import type { Bag } from '@/types';

const { patch, destroy } = vi.hoisted(() => ({
    patch: vi.fn(),
    destroy: vi.fn(),
}));

vi.mock('@inertiajs/react', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@inertiajs/react')>()),
    router: { patch, delete: destroy },
}));

const bag: Bag = {
    count: 3,
    lines: [
        {
            id: 1,
            variantId: 10,
            name: 'Satin wrap dress',
            url: '/products/satin-wrap-dress',
            colour: 'Cornflower',
            size: 'S',
            unitPrice: 24500,
            unitPriceFormatted: 'LKR 24,500',
            quantity: 1,
            maxQuantity: 4,
            totalFormatted: 'LKR 24,500',
            available: true,
            image: null,
        },
        {
            id: 2,
            variantId: 20,
            name: 'Wide trousers',
            url: '/products/wide-trousers',
            colour: 'Black',
            size: 'M',
            unitPrice: 18900,
            unitPriceFormatted: 'LKR 18,900',
            quantity: 2,
            maxQuantity: 2,
            totalFormatted: 'LKR 37,800',
            available: true,
            image: null,
        },
    ],
    subtotal: 62300,
    subtotalFormatted: 'LKR 62,300',
    shippingFormatted: null,
    total: 62300,
    totalFormatted: 'LKR 62,300',
};

function Harness({ contents = bag }: { contents?: Bag }) {
    const [open, setOpen] = useState(false);

    return (
        <>
            <button type="button" onClick={() => setOpen(true)}>
                Shopping bag
            </button>
            <BagDrawer
                open={open}
                onOpenChange={setOpen}
                bag={contents}
                checkoutHref="/checkout"
            />
        </>
    );
}

describe('BagDrawer', () => {
    beforeEach(() => {
        patch.mockClear();
        destroy.mockClear();
    });

    it('BAG-1 opens as a dialog naming the bag and its count', async () => {
        const user = userEvent.setup();
        render(<Harness />);

        await user.click(screen.getByRole('button', { name: 'Shopping bag' }));

        expect(
            screen.getByRole('dialog', { name: 'Your bag (3)' }),
        ).toBeInTheDocument();
    });

    it('BAG-2 shows each line’s name, colour, size, unit price and quantity', async () => {
        const user = userEvent.setup();
        render(<Harness />);
        await user.click(screen.getByRole('button', { name: 'Shopping bag' }));

        const line = screen
            .getByRole('heading', { name: 'Wide trousers' })
            .closest('li') as HTMLElement;

        expect(within(line).getByText('Black, size M')).toBeInTheDocument();
        expect(within(line).getByText('LKR 18,900')).toBeInTheDocument();
        expect(
            within(line).getByRole('group', {
                name: 'Quantity of Wide trousers',
            }),
        ).toHaveTextContent('2');
        expect(
            within(line).getByRole('button', { name: 'Remove Wide trousers' }),
        ).toBeInTheDocument();
    });

    it('BAG-3 shows the subtotal, delivery and total from the server', async () => {
        const user = userEvent.setup();
        render(<Harness />);
        await user.click(screen.getByRole('button', { name: 'Shopping bag' }));

        expect(screen.getByText('Calculated at checkout')).toBeInTheDocument();
        expect(screen.getAllByText('LKR 62,300')).toHaveLength(2);
    });

    it('BAG-3 sends a quantity change to the server, within the stock', async () => {
        const user = userEvent.setup();
        render(<Harness />);
        await user.click(screen.getByRole('button', { name: 'Shopping bag' }));

        const first = screen.getByRole('group', {
            name: 'Quantity of Satin wrap dress',
        });
        await user.click(
            within(first).getByRole('button', { name: 'Add one' }),
        );

        expect(patch).toHaveBeenCalledWith(
            '/bag/items/1',
            { quantity: 2 },
            expect.anything(),
        );
        expect(
            within(
                screen.getByRole('group', {
                    name: 'Quantity of Wide trousers',
                }),
            ).getByRole('button', { name: 'Add one' }),
        ).toBeDisabled();
    });

    it('BAG-2 removes a line', async () => {
        const user = userEvent.setup();
        render(<Harness />);
        await user.click(screen.getByRole('button', { name: 'Shopping bag' }));

        await user.click(
            screen.getByRole('button', { name: 'Remove Satin wrap dress' }),
        );

        expect(destroy).toHaveBeenCalledWith('/bag/items/1', expect.anything());
    });

    it('BAG-4 offers checkout and continue shopping', async () => {
        const user = userEvent.setup();
        render(<Harness />);
        await user.click(screen.getByRole('button', { name: 'Shopping bag' }));

        expect(
            screen.getByRole('link', { name: 'Proceed to checkout' }),
        ).toHaveAttribute('href', '/checkout');

        await user.click(
            screen.getByRole('button', { name: 'Continue shopping' }),
        );
        expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
    });

    it('closes with Escape and returns focus to the bag icon', async () => {
        const user = userEvent.setup();
        render(<Harness />);
        const opener = screen.getByRole('button', { name: 'Shopping bag' });
        await user.click(opener);

        await user.keyboard('{Escape}');

        expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
        await waitFor(() => expect(opener).toHaveFocus());
    });

    it('BAG-7 shows the illustrated empty bag with a way back to products', async () => {
        const user = userEvent.setup();
        render(<Harness contents={{ ...bag, count: 0, lines: [] }} />);
        await user.click(screen.getByRole('button', { name: 'Shopping bag' }));

        expect(
            screen.getByRole('heading', { name: 'Your bag is empty' }),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('link', { name: 'Shop new arrivals' }),
        ).toHaveAttribute('href', '/new-arrivals');
    });

    it('will not check out while a line is no longer available', async () => {
        const user = userEvent.setup();
        render(
            <Harness
                contents={{
                    ...bag,
                    lines: [{ ...bag.lines[0]!, available: false }],
                }}
            />,
        );
        await user.click(screen.getByRole('button', { name: 'Shopping bag' }));

        expect(
            screen.getByRole('button', { name: 'Proceed to checkout' }),
        ).toBeDisabled();
        expect(
            screen.getByText('No longer available. Remove it to check out.'),
        ).toBeInTheDocument();
    });
});
