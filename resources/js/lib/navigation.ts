import { account } from '@/routes';
import collections from '@/routes/collections';
import pages from '@/routes/pages';
import products from '@/routes/products';
import wishlist from '@/routes/wishlist';

export type NavLink = {
    label: string;
    href: string;
};

/*
 * Every storefront link lives here, so the header, the mobile menu and the
 * footer cannot drift apart.
 *
 * NAV-1: four links left of the logo, two to the right.
 * Dresses and Tops open Clothing with a filter applied (REQUIREMENTS section 9).
 */
export const shopLinks: NavLink[] = [
    { label: 'New Arrivals', href: products.newArrivals.url() },
    { label: 'Clothing', href: products.index.url() },
    {
        label: 'Dresses',
        href: products.index.url({ query: { category: 'dresses' } }),
    },
    {
        label: 'Tops',
        href: products.index.url({ query: { category: 'tops' } }),
    },
];

export const brandLinks: NavLink[] = [
    { label: 'Collections', href: collections.index.url() },
    { label: 'About Us', href: pages.about.url() },
];

/* Wishlist has no icon in the brief, so it sits in the menus and footer. */
export const accountLinks: NavLink[] = [
    { label: 'My Account', href: account.url() },
    { label: 'Wishlist', href: wishlist.index.url() },
    { label: 'Contact Us', href: pages.contact.url() },
];

export const footerColumns: { heading: string; links: NavLink[] }[] = [
    {
        heading: 'Shop',
        links: [
            { label: 'New Arrivals', href: products.newArrivals.url() },
            { label: 'Clothing', href: products.index.url() },
            { label: 'Collections', href: collections.index.url() },
            { label: 'Wishlist', href: wishlist.index.url() },
        ],
    },
    {
        heading: 'Help',
        links: [
            { label: 'Contact Us', href: pages.contact.url() },
            { label: 'FAQ', href: pages.faq.url() },
            { label: 'Shipping & Returns', href: pages.shippingReturns.url() },
        ],
    },
    {
        heading: 'Company',
        links: [
            { label: 'About Us', href: pages.about.url() },
            { label: 'My Account', href: account.url() },
        ],
    },
];

/**
 * Whether a link points at the page being shown. A link with a query only
 * matches when the query matches too, so "Dresses" is not current on
 * "Clothing".
 */
export function isCurrent(href: string, currentUrl: string): boolean {
    const link = new URL(href, 'http://store.test');
    const page = new URL(currentUrl, 'http://store.test');

    if (link.pathname !== page.pathname) {
        return false;
    }

    const linkCategory = link.searchParams.get('category');
    const pageCategory = page.searchParams.get('category');

    return linkCategory === pageCategory;
}
