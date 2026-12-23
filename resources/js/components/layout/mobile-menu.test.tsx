import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vite-plus/test';

import { MobileMenu } from '@/components/layout/mobile-menu';

describe('MobileMenu', () => {
    it('NAV-5 reaches every link, the account and the wishlist', () => {
        render(<MobileMenu open onOpenChange={vi.fn()} currentUrl="/" />);

        const menu = within(screen.getByRole('navigation', { name: 'Menu' }));

        for (const name of [
            'New Arrivals',
            'Clothing',
            'Dresses',
            'Tops',
            'Collections',
            'About Us',
            'My Account',
            'Wishlist',
        ]) {
            expect(menu.getByRole('link', { name })).toBeInTheDocument();
        }
    });

    it('NAV-5 closes with Escape', async () => {
        const user = userEvent.setup();
        const onOpenChange = vi.fn();
        render(<MobileMenu open onOpenChange={onOpenChange} currentUrl="/" />);

        await user.keyboard('{Escape}');

        expect(onOpenChange).toHaveBeenCalledWith(false);
    });

    it('closes when a link is chosen', async () => {
        const user = userEvent.setup();
        const onOpenChange = vi.fn();
        render(<MobileMenu open onOpenChange={onOpenChange} currentUrl="/" />);

        const link = screen.getByRole('link', { name: 'Clothing' });
        link.addEventListener('click', (event) => event.preventDefault());
        await user.click(link);

        expect(onOpenChange).toHaveBeenCalledWith(false);
    });
});
