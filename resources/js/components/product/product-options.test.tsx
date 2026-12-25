import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { describe, expect, it, vi } from 'vite-plus/test';

import { ProductOptions } from '@/components/product/product-options';
import { makeProduct } from '@/test/fixtures';
import type { AddToBag } from '@/types';

function Harness({ onAdd }: { onAdd: AddToBag }) {
    const [colourId, setColourId] = useState(10);

    return (
        <ProductOptions
            product={makeProduct()}
            colourId={colourId}
            onColour={setColourId}
            onAdd={onAdd}
            withQuantity
        />
    );
}

describe('ProductOptions', () => {
    it('PDP-5 explains that a size is needed instead of adding', async () => {
        const user = userEvent.setup();
        const onAdd = vi.fn();
        render(<Harness onAdd={onAdd} />);

        await user.click(screen.getByRole('button', { name: 'Add to bag' }));

        expect(onAdd).not.toHaveBeenCalled();
        expect(screen.getByRole('alert')).toHaveTextContent(
            'Choose a size to add this to your bag.',
        );
    });

    it('PDP-3 adds the chosen size and quantity', async () => {
        const user = userEvent.setup();
        const onAdd = vi.fn();
        render(<Harness onAdd={onAdd} />);

        await user.click(screen.getByRole('button', { name: 'S' }));
        await user.click(screen.getByRole('button', { name: 'Add one' }));
        await user.click(screen.getByRole('button', { name: 'Add to bag' }));

        expect(onAdd).toHaveBeenCalledWith(
            expect.objectContaining({ id: 7 }),
            expect.objectContaining({ id: 100 }),
            2,
        );
    });

    it('PDP-3 offers the sizes of the chosen colour and clears the size', async () => {
        const user = userEvent.setup();
        render(<Harness onAdd={vi.fn()} />);

        await user.click(screen.getByRole('button', { name: 'S' }));
        await user.click(screen.getByRole('button', { name: 'Black' }));

        expect(
            screen.queryByRole('button', { name: 'L' }),
        ).not.toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'S' })).toHaveAttribute(
            'aria-pressed',
            'false',
        );
    });
});
