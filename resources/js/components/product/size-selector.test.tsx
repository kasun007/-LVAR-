import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vite-plus/test';

import { SizeSelector } from '@/components/product/size-selector';

const variants = [
    { id: 1, colourId: 1, size: 'S', inStock: true },
    { id: 2, colourId: 1, size: 'M', inStock: false },
];

describe('SizeSelector', () => {
    it('PDP-3 cannot choose a sold-out size', async () => {
        const user = userEvent.setup();
        const onChange = vi.fn();
        render(
            <SizeSelector
                variants={variants}
                value={null}
                onChange={onChange}
            />,
        );

        const soldOut = screen.getByRole('button', { name: 'M, sold out' });
        await user.click(soldOut);

        expect(soldOut).toBeDisabled();
        expect(onChange).not.toHaveBeenCalled();
    });

    it('marks the chosen size', () => {
        render(
            <SizeSelector variants={variants} value={1} onChange={vi.fn()} />,
        );

        expect(screen.getByRole('button', { name: 'S' })).toHaveAttribute(
            'aria-pressed',
            'true',
        );
    });

    it('PDP-5 announces the error', () => {
        render(
            <SizeSelector
                variants={variants}
                value={null}
                onChange={vi.fn()}
                error="Choose a size to add this to your bag."
            />,
        );

        expect(screen.getByRole('alert')).toHaveTextContent(
            'Choose a size to add this to your bag.',
        );
        expect(
            screen.getByRole('group', { name: 'Size' }),
        ).toHaveAccessibleDescription('Choose a size to add this to your bag.');
    });

    it('PDP-4 opens the size guide', async () => {
        const user = userEvent.setup();
        const onGuide = vi.fn();
        render(
            <SizeSelector
                variants={variants}
                value={null}
                onChange={vi.fn()}
                onGuide={onGuide}
            />,
        );

        await user.click(screen.getByRole('button', { name: 'Size guide' }));

        expect(onGuide).toHaveBeenCalledOnce();
    });
});
