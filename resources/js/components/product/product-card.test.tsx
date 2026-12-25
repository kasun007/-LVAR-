import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vite-plus/test';

import { ProductCard } from '@/components/product/product-card';
import { makeProduct } from '@/test/fixtures';

describe('ProductCard', () => {
    it('CAT-1 shows the name, LKR price and colours', () => {
        render(<ProductCard product={makeProduct()} />);

        expect(
            screen.getByRole('heading', { name: 'Satin wrap dress' }),
        ).toBeInTheDocument();
        expect(screen.getByText('LKR 13,500')).toBeInTheDocument();
        expect(
            within(
                screen.getByRole('group', {
                    name: 'Colours for Satin wrap dress',
                }),
            ).getAllByRole('button'),
        ).toHaveLength(2);
    });

    it('CAT-2 shows the label set in admin', () => {
        render(<ProductCard product={makeProduct({ label: 'Bestseller' })} />);

        expect(screen.getByText('Bestseller')).toBeInTheDocument();
    });

    it('CAT-4 asks for a size, then sends the chosen variant', async () => {
        const user = userEvent.setup();
        const onAdd = vi.fn();
        const product = makeProduct();
        render(<ProductCard product={product} onAdd={onAdd} />);

        await user.click(screen.getByRole('button', { name: /Quick add/ }));

        expect(onAdd).not.toHaveBeenCalled();
        const sizes = screen.getByRole('group', {
            name: 'Choose a size for Satin wrap dress',
        });
        await user.click(within(sizes).getByRole('button', { name: 'L' }));

        expect(onAdd).toHaveBeenCalledWith(product, product.variants[2]);
    });

    it('CAT-4 cannot add a sold-out size', async () => {
        const user = userEvent.setup();
        render(<ProductCard product={makeProduct()} onAdd={vi.fn()} />);

        await user.click(screen.getByRole('button', { name: /Quick add/ }));

        expect(
            screen.getByRole('button', { name: 'M, sold out' }),
        ).toBeDisabled();
    });

    it('CAT-4 offers the sizes of the colour chosen on the card', async () => {
        const user = userEvent.setup();
        const onAdd = vi.fn();
        const product = makeProduct();
        render(<ProductCard product={product} onAdd={onAdd} />);

        await user.click(screen.getByRole('button', { name: 'Black' }));
        await user.click(screen.getByRole('button', { name: /Quick add/ }));
        await user.click(screen.getByRole('button', { name: 'M' }));

        expect(onAdd).toHaveBeenCalledWith(product, product.variants[4]);
    });

    it('CAT-4 adds a one-size product without asking', async () => {
        const user = userEvent.setup();
        const onAdd = vi.fn();
        const product = makeProduct({
            colours: [makeProduct().colours[0]!],
            variants: [
                { id: 300, colourId: 10, size: 'One size', inStock: true },
            ],
        });
        render(<ProductCard product={product} onAdd={onAdd} />);

        await user.click(screen.getByRole('button', { name: /Quick add/ }));

        expect(onAdd).toHaveBeenCalledWith(product, product.variants[0]);
    });

    it('CAT-5 saves to the wishlist with one press and removes with a second', async () => {
        const user = userEvent.setup();
        const onWish = vi.fn();
        const product = makeProduct();
        const { rerender } = render(
            <ProductCard product={product} onWish={onWish} />,
        );

        await user.click(
            screen.getByRole('button', {
                name: 'Add Satin wrap dress to wishlist',
            }),
        );
        expect(onWish).toHaveBeenLastCalledWith(product, true);

        rerender(<ProductCard product={product} onWish={onWish} wished />);
        await user.click(
            screen.getByRole('button', {
                name: 'Remove Satin wrap dress from wishlist',
            }),
        );
        expect(onWish).toHaveBeenLastCalledWith(product, false);
    });

    it('CAT-8 opens quick view', async () => {
        const user = userEvent.setup();
        const onQuickView = vi.fn();
        const product = makeProduct();
        render(<ProductCard product={product} onQuickView={onQuickView} />);

        await user.click(screen.getByRole('button', { name: /Quick view/ }));

        expect(onQuickView).toHaveBeenCalledWith(product);
    });

    it('offers no quick add when the product has sold out', () => {
        render(<ProductCard product={makeProduct({ soldOut: true })} />);

        expect(screen.getByText('Sold out')).toBeInTheDocument();
        expect(
            screen.queryByRole('button', { name: /Quick add/ }),
        ).not.toBeInTheDocument();
    });
});
