import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vite-plus/test';

import { SiteHeader } from '@/components/layout/site-header';

function renderHeader(
    overrides: Partial<Parameters<typeof SiteHeader>[0]> = {},
) {
    const props = {
        brand: 'Luxury Fashion',
        currentUrl: '/',
        bagCount: 0,
        accountHref: '/account',
        onSearch: vi.fn(),
        onBag: vi.fn(),
        onMenu: vi.fn(),
        ...overrides,
    };

    render(<SiteHeader {...props} />);

    return props;
}

describe('SiteHeader', () => {
    it('NAV-1 puts four shop links left of the logo and two brand links right', () => {
        renderHeader();

        const shop = within(screen.getByRole('navigation', { name: 'Shop' }));
        const brand = within(screen.getByRole('navigation', { name: 'Brand' }));

        expect(
            shop.getAllByRole('link').map((link) => link.textContent),
        ).toEqual(['New Arrivals', 'Clothing', 'Dresses', 'Tops']);
        expect(
            brand.getAllByRole('link').map((link) => link.textContent),
        ).toEqual(['Collections', 'About Us']);
    });

    it('NAV-1 sends Dresses and Tops to Clothing with a filter', () => {
        renderHeader();

        expect(screen.getByRole('link', { name: 'Dresses' })).toHaveAttribute(
            'href',
            '/clothing?category=dresses',
        );
        expect(screen.getByRole('link', { name: 'Tops' })).toHaveAttribute(
            'href',
            '/clothing?category=tops',
        );
    });

    it('NAV-1 links the brand name home', () => {
        renderHeader();

        expect(
            screen.getByRole('link', { name: 'Luxury Fashion' }),
        ).toHaveAttribute('href', '/');
    });

    it('NAV-2 gives the search, account and bag controls spoken labels', () => {
        renderHeader();

        expect(
            screen.getByRole('button', { name: 'Search' }),
        ).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Account' })).toHaveAttribute(
            'href',
            '/account',
        );
        expect(
            screen.getByRole('button', { name: 'Shopping bag, 0 items' }),
        ).toBeInTheDocument();
    });

    it('NAV-2 opens search and the bag from their icons', async () => {
        const user = userEvent.setup();
        const props = renderHeader();

        await user.click(screen.getByRole('button', { name: 'Search' }));
        await user.click(screen.getByRole('button', { name: /Shopping bag/ }));

        expect(props.onSearch).toHaveBeenCalledOnce();
        expect(props.onBag).toHaveBeenCalledOnce();
    });

    it('NAV-3 says how many items are in the bag', () => {
        renderHeader({ bagCount: 1 });

        expect(
            screen.getByRole('button', { name: 'Shopping bag, 1 item' }),
        ).toBeInTheDocument();
    });

    it('NAV-5 opens the menu from the menu button', async () => {
        const user = userEvent.setup();
        const props = renderHeader();

        await user.click(screen.getByRole('button', { name: 'Menu' }));

        expect(props.onMenu).toHaveBeenCalledOnce();
    });

    it('marks the link for the page being shown', () => {
        renderHeader({ currentUrl: '/clothing?category=dresses' });

        expect(screen.getByRole('link', { name: 'Dresses' })).toHaveAttribute(
            'aria-current',
            'page',
        );
        expect(
            screen.getByRole('link', { name: 'Clothing' }),
        ).not.toHaveAttribute('aria-current');
    });
});
